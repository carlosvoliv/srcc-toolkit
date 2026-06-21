<?php

declare(strict_types=1);

namespace Srcc\Tests\Validation;

use PHPUnit\Framework\TestCase;
use Srcc\Domain\ConsultaInput;
use Srcc\Domain\DataSrcc;
use Srcc\Validation\CodigoErro;
use Srcc\Validation\ValidadorArcc002;
use Srcc\Validation\Violacao;

final class ValidadorArcc002Test extends TestCase
{
    private ValidadorArcc002 $validador;

    private DataSrcc $hoje;

    protected function setUp(): void
    {
        $this->validador = new ValidadorArcc002;
        $this->hoje = DataSrcc::fromString('2026-06-21');
    }

    public function test_consulta_valida_nao_tem_violacoes(): void
    {
        self::assertSame([], $this->validador->validar($this->consulta(), $this->hoje));
    }

    public function test_inss_exige_beneficio(): void
    {
        $codigos = $this->codigos($this->validador->validar($this->consulta(['tpEmpregador' => '1']), $this->hoje));

        self::assertContains(CodigoErro::Ercc0018, $codigos);
    }

    public function test_beneficio_proibido_para_nao_inss(): void
    {
        $codigos = $this->codigos($this->validador->validar($this->consulta(['numBeneficio' => '1234567890']), $this->hoje));

        self::assertContains(CodigoErro::Ercc0025, $codigos);
    }

    public function test_data_base_obrigatoria(): void
    {
        $codigos = $this->codigos($this->validador->validar($this->consulta(['dtBaseConsulta' => null]), $this->hoje));

        self::assertContains(CodigoErro::Egen0043, $codigos);
    }

    public function test_data_base_nao_pode_ser_futura(): void
    {
        $codigos = $this->codigos($this->validador->validar($this->consulta(['dtBaseConsulta' => '2026-07-01']), $this->hoje));

        self::assertContains(CodigoErro::Ercc0026, $codigos);
    }

    public function test_cpf_e_cnpj_invalidos(): void
    {
        $codigos = $this->codigos($this->validador->validar(
            $this->consulta(['numCpf' => '00000000000', 'identdPartAdmdo' => '12']),
            $this->hoje,
        ));

        self::assertContains(CodigoErro::Ercc0007, $codigos);
        self::assertContains(CodigoErro::Ercc0008, $codigos);
    }

    /** @param array<string, string|null> $over */
    private function consulta(array $over = []): ConsultaInput
    {
        return ConsultaInput::fromArray(array_merge([
            'identdPartAdmdo' => '62313268',
            'numCpf' => '52998224725',
            'tpEmpregador' => '3',
            'dtBaseConsulta' => '2026-06-01',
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
