<?php

declare(strict_types=1);

namespace Srcc\Serialization;

use Srcc\Domain\ConsultaInput;
use Srcc\Domain\OperacaoInput;

/**
 * The operation as a field map (layout tag => value, nulls omitted), ready to
 * be wrapped in the REST API body. The API channel is JSON, one operation per
 * call (spec §6.4); the exact request envelope lives in Núclea's integration
 * manual, so this engine emits the operation fields and leaves the envelope to
 * the host.
 */
final class PayloadApi
{
    /** @return array<string, string> */
    public static function arcc001(OperacaoInput $o): array
    {
        return self::semNulos([
            'IdentdPartAdmdo' => $o->identdPartAdmdo,
            'NumCPF' => $o->numCpf,
            'TpEmpregador' => $o->tpEmpregador,
            'NumBeneficio' => $o->numBeneficio,
            'NumMatricula' => $o->numMatricula,
            'NumContrato' => $o->numContrato,
            'SitRegistro' => $o->sitRegistro,
            'TpEvento' => $o->tpEvento,
            'DtEvento' => $o->dtEvento,
            'DtContratoOrigem' => $o->dtContratoOrigem,
            'DtLiquidacaoContrato' => $o->dtLiquidacaoContrato,
            'CanalLiquidacao' => $o->canalLiquidacao,
            'TpLiquidacao' => $o->tpLiquidacao,
        ]);
    }

    /** @return array<string, string> */
    public static function arcc002(ConsultaInput $c): array
    {
        return self::semNulos([
            'IdentdPartAdmdo' => $c->identdPartAdmdo,
            'NumCPF' => $c->numCpf,
            'TpEmpregador' => $c->tpEmpregador,
            'NumBeneficio' => $c->numBeneficio,
            'NumMatricula' => $c->numMatricula,
            'DtBaseConsulta' => $c->dtBaseConsulta,
        ]);
    }

    /**
     * @param  array<string, string|null>  $campos
     * @return array<string, string>
     */
    private static function semNulos(array $campos): array
    {
        return array_filter($campos, static fn (?string $v): bool => $v !== null);
    }
}
