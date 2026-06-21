<?php

declare(strict_types=1);

namespace Srcc\Tests\Ingestion;

use PHPUnit\Framework\TestCase;
use Srcc\Ingestion\CsvReader;

final class CsvReaderTest extends TestCase
{
    public function test_le_arcc001_mapeia_colunas_e_expande_datas(): void
    {
        $csv = implode("\n", [
            'IdentdPartAdmdo;NumCPF;TpEmpregador;NumBeneficio;NumMatricula;NumContrato;SitRegistro;TpEvento;DtEvento;DtContratoOrigem;DtLiquidacaoContrato;CanalLiquidacao;TpLiquidacao',
            '62313268;52998224725;3;;;CTR-1;A;1;20260620;20260110;;;',
            '62313268;11144477735;1;1234567890;;CTR-2;A;2;20260601;;20260515;1;1',
        ]);

        $ops = (new CsvReader)->lerArcc001($csv);

        self::assertCount(2, $ops);

        self::assertSame('52998224725', $ops[0]->numCpf);
        self::assertSame('2026-06-20', $ops[0]->dtEvento);
        self::assertSame('2026-01-10', $ops[0]->dtContratoOrigem);
        self::assertNull($ops[0]->numBeneficio);
        self::assertNull($ops[0]->canalLiquidacao);

        self::assertSame('1234567890', $ops[1]->numBeneficio);
        self::assertSame('2026-05-15', $ops[1]->dtLiquidacaoContrato);
        self::assertSame('1', $ops[1]->canalLiquidacao);
    }

    public function test_le_arcc002(): void
    {
        $csv = implode("\n", [
            'IdentdPartAdmdo;NumCPF;TpEmpregador;NumBeneficio;NumMatricula;DtBaseConsulta',
            '62313268;52998224725;3;;MAT-9;20260601',
        ]);

        $consultas = (new CsvReader)->lerArcc002($csv);

        self::assertCount(1, $consultas);
        self::assertSame('MAT-9', $consultas[0]->numMatricula);
        self::assertSame('2026-06-01', $consultas[0]->dtBaseConsulta);
        self::assertNull($consultas[0]->numBeneficio);
    }

    public function test_ignora_cabecalho_e_linhas_em_branco(): void
    {
        $csv = "cabecalho;ignorado\n\n62313268;52998224725;3;;;CTR-1;A;1;20260620;20260110;;;\n\n";

        $ops = (new CsvReader)->lerArcc001($csv);

        self::assertCount(1, $ops);
        self::assertSame('CTR-1', $ops[0]->numContrato);
    }

    public function test_data_malformada_passa_intacta_para_validacao(): void
    {
        $csv = "h\n62313268;52998224725;3;;;CTR-1;A;1;2026-6-1;;;;";

        $ops = (new CsvReader)->lerArcc001($csv);

        self::assertSame('2026-6-1', $ops[0]->dtEvento);
    }
}
