<?php

declare(strict_types=1);

namespace Srcc\Tests\Validation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Srcc\Domain\DataSrcc;
use Srcc\Domain\OperacaoInput;
use Srcc\Validation\CodigoErro;
use Srcc\Validation\ValidadorArcc001;
use Srcc\Validation\Violacao;

final class ValidadorArcc001Test extends TestCase
{
    private ValidadorArcc001 $validador;

    private DataSrcc $hoje;

    protected function setUp(): void
    {
        $this->validador = new ValidadorArcc001;
        $this->hoje = DataSrcc::fromString('2026-06-21');
    }

    public function test_portabilidade_valida_nao_tem_violacoes(): void
    {
        self::assertSame([], $this->validador->validar($this->op(), $this->hoje));
    }

    public function test_liquidacao_antecipada_valida_nao_tem_violacoes(): void
    {
        $op = $this->op([
            'tpEvento' => '2',
            'dtContratoOrigem' => null,
            'dtLiquidacaoContrato' => '2026-05-01',
            'canalLiquidacao' => '1',
            'tpLiquidacao' => '1',
        ]);

        self::assertSame([], $this->validador->validar($op, $this->hoje));
    }

    public function test_refinanciamento_valido_nao_tem_violacoes(): void
    {
        self::assertSame([], $this->validador->validar($this->op(['tpEvento' => '3']), $this->hoje));
    }

    /**
     * @param  array<string, string|null>  $over
     * @param  list<CodigoErro>  $esperados
     */
    #[DataProvider('casos')]
    public function test_regras(array $over, array $esperados): void
    {
        $codigos = $this->codigos($this->validador->validar($this->op($over), $this->hoje));

        foreach ($esperados as $codigo) {
            self::assertContains($codigo, $codigos, "esperava {$codigo->value}");
        }
    }

    /** @return iterable<string, array{array<string, string|null>, list<CodigoErro>}> */
    public static function casos(): iterable
    {
        yield 'cpf inválido' => [['numCpf' => '12345678900'], [CodigoErro::Ercc0007]];
        yield 'cnpj base inválido' => [['identdPartAdmdo' => '123'], [CodigoErro::Ercc0008]];
        yield 'empregador fora do domínio' => [['tpEmpregador' => '9'], [CodigoErro::Ercc0017]];
        yield 'inss sem benefício' => [['tpEmpregador' => '1'], [CodigoErro::Ercc0018]];
        yield 'benefício em não-inss' => [['numBeneficio' => '1234567890'], [CodigoErro::Ercc0025]];
        yield 'data futura' => [['dtEvento' => '2026-07-01'], [CodigoErro::Ercc0026]];
        yield 'contrato com caractere inválido' => [['numContrato' => 'CTR 1'], [CodigoErro::Ercc0040]];
        yield 'situação fora do domínio' => [['sitRegistro' => 'X'], [CodigoErro::Ercc0041]];
        yield 'evento fora do domínio' => [['tpEvento' => '9'], [CodigoErro::Ercc0020]];
        yield 'portabilidade sem origem' => [['dtContratoOrigem' => null], [CodigoErro::Ercc0021]];
        yield 'portabilidade com tpLiq/dtLiq/canal' => [
            ['tpLiquidacao' => '1', 'dtLiquidacaoContrato' => '2026-05-01', 'canalLiquidacao' => '1'],
            [CodigoErro::Ercc0029, CodigoErro::Ercc0035, CodigoErro::Ercc0037],
        ];
        yield 'refinanciamento sem origem' => [['tpEvento' => '3', 'dtContratoOrigem' => null], [CodigoErro::Ercc0022]];
        yield 'liq. antecipada faltando campos' => [
            ['tpEvento' => '2', 'dtContratoOrigem' => null],
            [CodigoErro::Ercc0023, CodigoErro::Ercc0024, CodigoErro::Ercc0034],
        ];
        yield 'liq. antecipada com origem' => [
            ['tpEvento' => '2', 'dtLiquidacaoContrato' => '2026-05-01', 'canalLiquidacao' => '1', 'tpLiquidacao' => '1'],
            [CodigoErro::Ercc0028],
        ];
        yield 'canal fora do domínio' => [
            ['tpEvento' => '2', 'dtContratoOrigem' => null, 'dtLiquidacaoContrato' => '2026-05-01', 'canalLiquidacao' => '9', 'tpLiquidacao' => '1'],
            [CodigoErro::Ercc0019],
        ];
        yield 'evento antes da origem' => [['dtEvento' => '2026-01-05', 'dtContratoOrigem' => '2026-01-10'], [CodigoErro::Ercc0042]];
        yield 'obrigatórios ausentes' => [
            ['numCpf' => null, 'numContrato' => null, 'dtEvento' => null],
            [CodigoErro::Egen0043],
        ];
    }

    public function test_acumula_todas_as_violacoes(): void
    {
        $codigos = $this->codigos($this->validador->validar(new OperacaoInput, $this->hoje));

        // An empty operation trips every mandatory field at once.
        self::assertContains(CodigoErro::Egen0043, $codigos);
        self::assertGreaterThanOrEqual(5, count($codigos));
    }

    public function test_lote_marca_duplicidade_cpf_contrato(): void
    {
        $op = $this->op();
        $resultado = $this->validador->validarLote([$op, $op], $this->hoje);

        self::assertContains(CodigoErro::Ercc0031, $this->codigos($resultado[0]));
        self::assertContains(CodigoErro::Ercc0031, $this->codigos($resultado[1]));
    }

    public function test_janela_de_retroatividade_opt_in(): void
    {
        $validador = new ValidadorArcc001(maxDiasRetroagir: 30);
        $op = $this->op(['dtEvento' => '2026-01-01']); // ~171 days before hoje

        self::assertContains(CodigoErro::Ercc0027, $this->codigos($validador->validar($op, $this->hoje)));
        // Without the window configured, no ERCC0027.
        self::assertNotContains(CodigoErro::Ercc0027, $this->codigos($this->validador->validar($op, $this->hoje)));
    }

    /**
     * @param  array<string, string|null>  $over
     */
    private function op(array $over = []): OperacaoInput
    {
        return OperacaoInput::fromArray(array_merge([
            'identdPartAdmdo' => '62313268',
            'numCpf' => '52998224725',
            'tpEmpregador' => '3',
            'numContrato' => 'CTR-1',
            'sitRegistro' => 'A',
            'tpEvento' => '1',
            'dtEvento' => '2026-06-20',
            'dtContratoOrigem' => '2026-01-10',
        ], $over));
    }

    /**
     * @param  list<Violacao>  $violacoes
     * @return list<CodigoErro>
     */
    private function codigos(array $violacoes): array
    {
        return array_map(static fn (Violacao $v): CodigoErro => $v->codigo, $violacoes);
    }
}
