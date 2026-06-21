<?php

declare(strict_types=1);

namespace Srcc\Validation;

use Srcc\Domain\Beneficio;
use Srcc\Domain\CnpjBase;
use Srcc\Domain\Cpf;
use Srcc\Domain\DataSrcc;
use Srcc\Domain\TipoEmpregador;

/**
 * Field checks shared by ARCC001 and ARCC002 — identity (CNPJ base), CPF,
 * employer domain and the INSS/benefit rules, plus a not-in-the-future date
 * check. Each appends to a {@see Violacoes} accumulator.
 */
trait ChecagensComuns
{
    protected function checarIdentdPartAdmdo(?string $valor, Violacoes $v): void
    {
        if ($valor === null) {
            $v->add(CodigoErro::Egen0043, 'identdPartAdmdo');
        } elseif (! CnpjBase::isValid($valor)) {
            $v->add(CodigoErro::Ercc0008, 'identdPartAdmdo');
        }
    }

    protected function checarCpf(?string $valor, Violacoes $v): void
    {
        if ($valor === null) {
            $v->add(CodigoErro::Egen0043, 'numCpf');
        } elseif (! Cpf::isValid($valor)) {
            $v->add(CodigoErro::Ercc0007, 'numCpf');
        }
    }

    protected function checarTipoEmpregador(?string $valor, Violacoes $v): ?TipoEmpregador
    {
        if ($valor === null) {
            $v->add(CodigoErro::Egen0043, 'tpEmpregador');

            return null;
        }

        $empregador = TipoEmpregador::tryFromCodigo($valor);
        if ($empregador === null) {
            $v->add(CodigoErro::Ercc0017, 'tpEmpregador');
        }

        return $empregador;
    }

    /**
     * Benefit format if present, plus the conditional rule: required for INSS
     * (ERCC0018), forbidden for any other employer (ERCC0025).
     */
    protected function checarBeneficio(?string $beneficio, ?TipoEmpregador $empregador, Violacoes $v): void
    {
        if ($beneficio !== null && ! Beneficio::isValid($beneficio)) {
            $v->add(CodigoErro::Egen0043, 'numBeneficio');
        }

        if ($empregador === TipoEmpregador::Inss && $beneficio === null) {
            $v->add(CodigoErro::Ercc0018, 'numBeneficio');
        }

        if ($empregador !== null && $empregador !== TipoEmpregador::Inss && $beneficio !== null) {
            $v->add(CodigoErro::Ercc0025, 'numBeneficio');
        }
    }

    protected function checarMatricula(?string $matricula, Violacoes $v): void
    {
        if ($matricula !== null && mb_strlen($matricula) > 30) {
            $v->add(CodigoErro::Egen0043, 'numMatricula');
        }
    }

    /**
     * Validates an optional date field's format and that it is not in the
     * future (ERCC0026). Returns the parsed date when well-formed, else null.
     */
    protected function checarData(?string $raw, string $campo, DataSrcc $hoje, Violacoes $v): ?DataSrcc
    {
        if ($raw === null) {
            return null;
        }

        if (! DataSrcc::isValid($raw)) {
            $v->add(CodigoErro::Egen0043, $campo);

            return null;
        }

        $data = DataSrcc::fromString($raw);
        if ($data->isAfter($hoje)) {
            $v->add(CodigoErro::Ercc0026, $campo);
        }

        return $data;
    }
}
