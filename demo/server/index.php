<?php

declare(strict_types=1);

/**
 * Tiny demo backend for srcc-toolkit. NOT part of the library — a thin HTTP
 * surface so the Vue operation screen can drive the real engine: ingest a batch
 * (CSV / manual / backoffice), validate (ERCC oracle), correct rejected rows,
 * then send and reconcile the return.
 *
 *   php -S 127.0.0.1:8000 -t demo/server
 */

use Demo\Gateway\FakeNuclea;
use Demo\Store\LoteStore;
use Demo\Support\Fixtures;
use Srcc\Domain\DataSrcc;
use Srcc\Domain\OperacaoInput;
use Srcc\Ingestion\CsvReader;
use Srcc\Retorno\RetParser;
use Srcc\Serialization\NomeArquivo;
use Srcc\Serialization\XmlWriter;
use Srcc\Validation\ValidadorArcc001;
use Srcc\Validation\Violacao;

$container = require __DIR__.'/bootstrap.php';
/** @var LoteStore $store */
$store = $container['store'];

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    match (true) {
        $method === 'GET' && $path === '/api/health' => json(['ok' => true]),
        $method === 'GET' && $path === '/api/sample' => enviarSample(),
        $method === 'GET' && $path === '/api/lotes' => json(listar($store)),
        $method === 'GET' && preg_match('#^/api/lotes/(\d+)$#', $path, $m) === 1 => mostrar($store, (int) $m[1]),
        $method === 'POST' && $path === '/api/lotes/csv' => json(importarCsv($store)),
        $method === 'POST' && $path === '/api/lotes/manual' => json(importarManual($store)),
        $method === 'POST' && $path === '/api/lotes/backoffice' => json(importarBackoffice($store)),
        $method === 'PATCH' && preg_match('#^/api/registros/(\d+)$#', $path, $m) === 1 => json(corrigir($store, (int) $m[1])),
        $method === 'POST' && preg_match('#^/api/lotes/(\d+)/enviar$#', $path, $m) === 1 => json(enviar($store, (int) $m[1])),
        default => fail(404, 'Not found.'),
    };
} catch (Throwable $e) {
    fail(500, $e->getMessage());
}

/** @return array<string,mixed> */
function listar(LoteStore $store): array
{
    $bucket = isset($_GET['bucket']) && $_GET['bucket'] !== '' ? (string) $_GET['bucket'] : null;
    $busca = trim((string) ($_GET['search'] ?? ''));
    $pagina = max(1, (int) ($_GET['page'] ?? 1));

    $r = $store->listar($bucket, $busca, $pagina, 10);

    return ['data' => $r['rows'], 'total' => $r['total'], 'summary' => $r['summary']];
}

function mostrar(LoteStore $store, int $id): void
{
    $lote = $store->encontrar($id);
    $lote === null ? fail(404, 'Lote não encontrado.') : json($lote);
}

/** @return array<string,mixed> */
function importarCsv(LoteStore $store): array
{
    $file = $_FILES['arquivo'] ?? null;
    if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        fail(422, 'Envie um arquivo CSV no campo "arquivo".');
        exit;
    }

    $operacoes = (new CsvReader)->lerArcc001((string) file_get_contents($file['tmp_name']));
    $dados = array_map(opParaDados(...), $operacoes);

    return criar($store, 'csv', $dados);
}

/** @return array<string,mixed> */
function importarManual(LoteStore $store): array
{
    $body = corpoJson();
    $operacoes = is_array($body['operacoes'] ?? null) ? $body['operacoes'] : [];

    if ($operacoes === []) {
        fail(422, 'Informe ao menos uma operação.');
        exit;
    }

    return criar($store, 'manual', array_map(static fn ($o): array => normalizar(is_array($o) ? $o : []), $operacoes));
}

/** @return array<string,mixed> */
function importarBackoffice(LoteStore $store): array
{
    return criar($store, 'backoffice', array_map(normalizar(...), Fixtures::backoffice()));
}

/**
 * @param  list<array<string,string|null>>  $dados
 * @return array<string,mixed>
 */
function criar(LoteStore $store, string $origem, array $dados): array
{
    $registros = array_map(static function (array $d): array {
        $v = validar($d);

        return ['dados' => $d, 'violacoes' => $v['violacoes'], 'status' => $v['status']];
    }, $dados);

    $loteId = $store->criarLote('arcc001', $origem, $registros);

    return $store->encontrar($loteId) ?? [];
}

/** @return array<string,mixed> */
function corrigir(LoteStore $store, int $registroId): array
{
    $registro = $store->registro($registroId);
    if ($registro === null) {
        fail(404, 'Registro não encontrado.');
        exit;
    }

    $body = corpoJson();
    $dados = normalizar(is_array($body['dados'] ?? null) ? $body['dados'] : []);
    $v = validar($dados);

    $store->atualizarRegistro($registroId, $dados, $v['violacoes'], $v['status']);

    return $store->registro($registroId) ?? [];
}

/** @return array<string,mixed> */
function enviar(LoteStore $store, int $loteId): array
{
    $lote = $store->encontrar($loteId);
    if ($lote === null) {
        fail(404, 'Lote não encontrado.');
        exit;
    }

    $prontos = array_values(array_filter($lote['registros'], static fn (array $r): bool => $r['status'] === 'valido'));
    if ($prontos === []) {
        fail(422, 'Não há registros válidos para enviar. Corrija as pendências primeiro.');
        exit;
    }

    // Serialize what we send (proof) + the file name, then run it through the
    // fake registry and reconcile the return by CPF+contract.
    $operacoes = array_map(static fn (array $r): OperacaoInput => OperacaoInput::fromArray($r['dados']), $prontos);
    $xml = (new XmlWriter)->arcc001($operacoes);
    $nome = NomeArquivo::montar('ARCC001', '62313268', DataSrcc::fromString(date('Y-m-d')), 1);

    $ret = (new FakeNuclea)->processar(array_map(static fn (array $r): array => [
        'numCpf' => $r['dados']['numCpf'] ?? null,
        'numContrato' => $r['dados']['numContrato'] ?? null,
        'sitRegistro' => $r['dados']['sitRegistro'] ?? null,
    ], $prontos));

    $porChave = [];
    foreach ($prontos as $r) {
        $chave = ($r['dados']['numCpf'] ?? '').'|'.($r['dados']['numContrato'] ?? '');
        $porChave[$chave] = $r['id'];
    }

    foreach ((new RetParser)->arcc001($ret) as $item) {
        if (isset($porChave[$item->chave()])) {
            $store->marcarRetorno($porChave[$item->chave()], $item->aceito, $item->codErro);
        }
    }

    return [
        'lote' => $store->encontrar($loteId),
        'nome_arquivo' => $nome,
        'arquivo_xml' => $xml,
    ];
}

/**
 * @param  array<string,string|null>  $dados
 * @return array{violacoes: list<array<string,string>>, status: string}
 */
function validar(array $dados): array
{
    $violacoes = (new ValidadorArcc001)->validar(OperacaoInput::fromArray($dados), DataSrcc::fromString(date('Y-m-d')));

    $arr = array_map(static fn (Violacao $v): array => [
        'codigo' => $v->codigo->value,
        'campo' => $v->campo,
        'mensagem' => $v->mensagem,
    ], $violacoes);

    return ['violacoes' => $arr, 'status' => $arr === [] ? 'valido' : 'invalido'];
}

/** @return array<string,string|null> */
function opParaDados(OperacaoInput $o): array
{
    return [
        'identdPartAdmdo' => $o->identdPartAdmdo, 'numCpf' => $o->numCpf, 'tpEmpregador' => $o->tpEmpregador,
        'numBeneficio' => $o->numBeneficio, 'numMatricula' => $o->numMatricula, 'numContrato' => $o->numContrato,
        'sitRegistro' => $o->sitRegistro, 'tpEvento' => $o->tpEvento, 'dtEvento' => $o->dtEvento,
        'dtContratoOrigem' => $o->dtContratoOrigem, 'dtLiquidacaoContrato' => $o->dtLiquidacaoContrato,
        'canalLiquidacao' => $o->canalLiquidacao, 'tpLiquidacao' => $o->tpLiquidacao,
    ];
}

/**
 * @param  array<string,mixed>  $dados
 * @return array<string,string|null>
 */
function normalizar(array $dados): array
{
    /** @var array<string,string|null> $strings */
    $strings = array_map(static fn ($v): ?string => $v === null ? null : (string) $v, $dados);

    return opParaDados(OperacaoInput::fromArray($strings));
}

function enviarSample(): void
{
    $csv = Fixtures::sampleCsv();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="srcc-exemplo.csv"');
    echo $csv;
}

/** @return array<string,mixed> */
function corpoJson(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);

    return is_array($data) ? $data : [];
}

/** @param array<string,mixed> $payload */
function json(array $payload): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function fail(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
}
