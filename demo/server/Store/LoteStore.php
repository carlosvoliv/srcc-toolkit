<?php

declare(strict_types=1);

namespace Demo\Store;

use PDO;

/**
 * Persists SRCC batches ("lotes") and their records across the stateless PHP
 * requests. A record's status drives the triage: `invalido` (has violations) →
 * `valido` (clean, ready to send) → `aceito` / `recusado` (after the return).
 */
final class LoteStore
{
    public function __construct(private readonly PDO $pdo)
    {
        $this->migrate();
    }

    /**
     * @param  list<array{dados: array<string,string|null>, violacoes: array<int,array<string,string>>, status: string}>  $registros
     */
    public function criarLote(string $tipo, string $origem, array $registros): int
    {
        $this->pdo->prepare(
            'INSERT INTO lotes (tipo, origem, created_at) VALUES (:tipo, :origem, :created_at)'
        )->execute([':tipo' => $tipo, ':origem' => $origem, ':created_at' => gmdate('c')]);

        $loteId = (int) $this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare(
            'INSERT INTO registros (lote_id, ordem, dados, status, violacoes, cod_erro)
             VALUES (:lote_id, :ordem, :dados, :status, :violacoes, NULL)'
        );
        foreach ($registros as $ordem => $registro) {
            $stmt->execute([
                ':lote_id' => $loteId,
                ':ordem' => $ordem,
                ':dados' => json_encode($registro['dados'], JSON_UNESCAPED_UNICODE),
                ':status' => $registro['status'],
                ':violacoes' => json_encode($registro['violacoes'], JSON_UNESCAPED_UNICODE),
            ]);
        }

        return $loteId;
    }

    /**
     * @return array{rows: list<array<string,mixed>>, total: int, summary: array<string,int>}
     */
    public function listar(?string $bucket, string $busca, int $pagina, int $porPagina): array
    {
        $lotes = array_map($this->montarLote(...), $this->pdo->query('SELECT * FROM lotes ORDER BY id DESC')->fetchAll());

        if ($bucket !== null) {
            $lotes = array_values(array_filter($lotes, static fn (array $l): bool => $l['bucket'] === $bucket));
        }
        if ($busca !== '') {
            $lotes = array_values(array_filter($lotes, static fn (array $l): bool => str_contains(strtolower($l['ref']), strtolower($busca))));
        }

        $total = count($lotes);
        $rows = array_slice($lotes, ($pagina - 1) * $porPagina, $porPagina);

        return ['rows' => $rows, 'total' => $total, 'summary' => $this->resumo()];
    }

    /** @return array<string,mixed>|null */
    public function encontrar(int $id): ?array
    {
        $lote = $this->loteRow($id);
        if ($lote === null) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM registros WHERE lote_id = :id ORDER BY ordem ASC');
        $stmt->execute([':id' => $id]);

        return [...$lote, 'registros' => array_map($this->montarRegistro(...), $stmt->fetchAll())];
    }

    /** @return array<string,mixed>|null */
    public function registro(int $registroId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM registros WHERE id = :id');
        $stmt->execute([':id' => $registroId]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->montarRegistro($row);
    }

    /**
     * @param  array<string,string|null>  $dados
     * @param  array<int,array<string,string>>  $violacoes
     */
    public function atualizarRegistro(int $registroId, array $dados, array $violacoes, string $status): void
    {
        $this->pdo->prepare(
            'UPDATE registros SET dados = :dados, violacoes = :violacoes, status = :status, cod_erro = NULL WHERE id = :id'
        )->execute([
            ':dados' => json_encode($dados, JSON_UNESCAPED_UNICODE),
            ':violacoes' => json_encode($violacoes, JSON_UNESCAPED_UNICODE),
            ':status' => $status,
            ':id' => $registroId,
        ]);
    }

    public function marcarRetorno(int $registroId, bool $aceito, ?string $codErro): void
    {
        $this->pdo->prepare(
            'UPDATE registros SET status = :status, cod_erro = :cod_erro WHERE id = :id'
        )->execute([
            ':status' => $aceito ? 'aceito' : 'recusado',
            ':cod_erro' => $codErro,
            ':id' => $registroId,
        ]);
    }

    /** @return array<string,int> */
    public function resumo(): array
    {
        $lotes = array_map($this->montarLote(...), $this->pdo->query('SELECT * FROM lotes')->fetchAll());

        $conta = static fn (string $bucket): int => count(array_filter($lotes, static fn (array $l): bool => $l['bucket'] === $bucket));

        return [
            'total' => count($lotes),
            'precisa_acao' => $conta('precisa_acao'),
            'validado' => $conta('validado'),
            'processado' => $conta('processado'),
        ];
    }

    /** @return array<string,mixed>|null */
    private function loteRow(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM lotes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->montarLote($row);
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function montarLote(array $row): array
    {
        $id = (int) $row['id'];
        $contagem = $this->contagem($id);
        [$status, $bucket] = $this->derivar($contagem);

        return [
            'id' => $id,
            'ref' => sprintf('LOTE_%05d', $id),
            'tipo' => $row['tipo'],
            'origem' => $row['origem'],
            'created_at' => $row['created_at'],
            'status' => $status,
            'bucket' => $bucket,
            'total' => array_sum($contagem),
            ...$contagem,
        ];
    }

    /** @return array{invalido:int,valido:int,aceito:int,recusado:int} */
    private function contagem(int $loteId): array
    {
        $stmt = $this->pdo->prepare('SELECT status, COUNT(*) c FROM registros WHERE lote_id = :id GROUP BY status');
        $stmt->execute([':id' => $loteId]);

        $base = ['invalido' => 0, 'valido' => 0, 'aceito' => 0, 'recusado' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $base[$row['status']] = (int) $row['c'];
        }

        return $base;
    }

    /**
     * @param  array{invalido:int,valido:int,aceito:int,recusado:int}  $c
     * @return array{0:string,1:string}
     */
    private function derivar(array $c): array
    {
        return match (true) {
            $c['invalido'] > 0 => ['pendente', 'precisa_acao'],
            $c['recusado'] > 0 => ['recusado_parcial', 'precisa_acao'],
            $c['valido'] > 0 => ['validado', 'validado'],
            $c['aceito'] > 0 => ['processado', 'processado'],
            default => ['vazio', 'vazio'],
        };
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function montarRegistro(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'ordem' => (int) $row['ordem'],
            'dados' => json_decode((string) $row['dados'], true),
            'status' => $row['status'],
            'violacoes' => json_decode((string) $row['violacoes'], true),
            'cod_erro' => $row['cod_erro'],
        ];
    }

    private function migrate(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS lotes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tipo TEXT NOT NULL,
                origem TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS registros (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                lote_id INTEGER NOT NULL,
                ordem INTEGER NOT NULL,
                dados TEXT NOT NULL,
                status TEXT NOT NULL,
                violacoes TEXT NOT NULL,
                cod_erro TEXT
            )'
        );
    }
}
