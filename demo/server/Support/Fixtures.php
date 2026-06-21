<?php

declare(strict_types=1);

namespace Demo\Support;

/**
 * Synthetic sample data — valid-format placeholder CPFs and fictional contracts,
 * deliberately mixing clean rows with each kind of ERCC problem so the operator
 * has something to correct. No real client or operation.
 */
final class Fixtures
{
    /** A sample ARCC001 CSV (header + a clean row and several to fix). */
    public static function sampleCsv(): string
    {
        return implode("\n", [
            'IdentdPartAdmdo;NumCPF;TpEmpregador;NumBeneficio;NumMatricula;NumContrato;SitRegistro;TpEvento;DtEvento;DtContratoOrigem;DtLiquidacaoContrato;CanalLiquidacao;TpLiquidacao',
            // clean portability
            '62313268;52998224725;3;;;CTR-1;A;1;20260601;20260110;;;',
            // INSS without benefit (ERCC0018) + benefit missing
            '62313268;11144477735;1;;;CTR-2;A;1;20260601;20260115;;;',
            // early settlement missing channel/type/date (ERCC0023/0024/0034)
            '62313268;39053344705;3;;;CTR-3;A;2;20260601;;;;',
            // invalid CPF (ERCC0007)
            '62313268;11111111111;3;;;CTR-4;A;1;20260605;20260201;;;',
            // clean inactivation (will be rejected by the registry on send: ERCC0039)
            '62313268;12345678909;3;;;CTR-5;I;1;20260601;20260101;;;',
        ]);
    }

    /**
     * Backoffice feed (already-approved contracts pulled from a DB), as raw
     * operation field maps — same shape a manual entry produces.
     *
     * @return list<array<string,string|null>>
     */
    public static function backoffice(): array
    {
        return [
            ['identdPartAdmdo' => '62313268', 'numCpf' => '52998224725', 'tpEmpregador' => '3', 'numContrato' => 'BKO-1', 'sitRegistro' => 'A', 'tpEvento' => '1', 'dtEvento' => '2026-06-02', 'dtContratoOrigem' => '2026-02-01'],
            ['identdPartAdmdo' => '62313268', 'numCpf' => '11144477735', 'tpEmpregador' => '1', 'numBeneficio' => '1234567890', 'numContrato' => 'BKO-2', 'sitRegistro' => 'A', 'tpEvento' => '3', 'dtEvento' => '2026-06-02', 'dtContratoOrigem' => '2026-01-20'],
            // non-INSS carrying a benefit (ERCC0025) — to correct
            ['identdPartAdmdo' => '62313268', 'numCpf' => '39053344705', 'tpEmpregador' => '3', 'numBeneficio' => '9999999999', 'numContrato' => 'BKO-3', 'sitRegistro' => 'A', 'tpEvento' => '1', 'dtEvento' => '2026-06-02', 'dtContratoOrigem' => '2026-03-01'],
        ];
    }
}
