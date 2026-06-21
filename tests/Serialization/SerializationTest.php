<?php

declare(strict_types=1);

namespace Srcc\Tests\Serialization;

use DOMDocument;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Srcc\Domain\ConsultaInput;
use Srcc\Domain\DataSrcc;
use Srcc\Domain\OperacaoInput;
use Srcc\Serialization\Encoding;
use Srcc\Serialization\NomeArquivo;
use Srcc\Serialization\PayloadApi;
use Srcc\Serialization\XmlWriter;

final class SerializationTest extends TestCase
{
    public function test_nome_arquivo_segue_a_convencao(): void
    {
        $nome = NomeArquivo::montar('ARCC001', '62313268', DataSrcc::fromString('2010-05-10'), 39);

        self::assertSame('ARCC001_62313268_20100510_00039', $nome);
        self::assertSame(
            ['tipo' => 'ARCC001', 'ispb' => '62313268', 'data' => '20100510', 'sequencia' => 39],
            NomeArquivo::analisar($nome),
        );
    }

    public function test_nome_arquivo_rejeita_ispb_e_sequencia_invalidos(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NomeArquivo::montar('ARCC001', '123', DataSrcc::fromString('2010-05-10'), 39);
    }

    public function test_nome_arquivo_rejeita_sequencia_fora_da_faixa(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NomeArquivo::montar('ARCC001', '62313268', DataSrcc::fromString('2010-05-10'), 100000);
    }

    public function test_xml_arcc001_emite_campos_na_ordem_e_omite_nulos(): void
    {
        $xml = (new XmlWriter)->arcc001([new OperacaoInput(
            identdPartAdmdo: '62313268',
            numCpf: '52998224725',
            tpEmpregador: '3',
            numContrato: 'CTR-1',
            sitRegistro: 'A',
            tpEvento: '1',
            dtEvento: '2026-06-20',
            dtContratoOrigem: '2026-01-10',
        )]);

        $tags = $this->tagsDoGrupo($xml, 'ARCC001', 'Grupo_ARCC001_DadOper');

        self::assertSame([
            'IdentdPartAdmdo', 'NumCPF', 'TpEmpregador', 'NumContrato',
            'SitRegistro', 'TpEvento', 'DtEvento', 'DtContratoOrigem',
        ], $tags);
        self::assertStringContainsString('<NumCPF>52998224725</NumCPF>', $xml);
        self::assertStringNotContainsString('NumBeneficio', $xml);
        self::assertStringNotContainsString('TpLiquidacao', $xml);
    }

    public function test_xml_arcc002_emite_grupo_de_consulta(): void
    {
        $xml = (new XmlWriter)->arcc002([new ConsultaInput(
            identdPartAdmdo: '62313268',
            numCpf: '52998224725',
            tpEmpregador: '1',
            numBeneficio: '1234567890',
            dtBaseConsulta: '2026-06-01',
        )]);

        $tags = $this->tagsDoGrupo($xml, 'ARCC002', 'Grupo_ARCC002_ConsServ');

        self::assertSame(['IdentdPartAdmdo', 'NumCPF', 'TpEmpregador', 'NumBeneficio', 'DtBaseConsulta'], $tags);
        self::assertStringNotContainsString('NumMatricula', $xml);
    }

    public function test_encoding_para_utf16be_sem_bom(): void
    {
        $xml = (new XmlWriter)->arcc001([new OperacaoInput(numCpf: '52998224725')]);
        $bytes = Encoding::paraUtf16BeSemBom($xml);

        self::assertSame(0, strlen($bytes) % 2, 'UTF-16 bytes must be even');
        self::assertStringStartsWith("\x00<", $bytes, 'UTF-16BE has no BOM and starts with the < of the declaration');
        self::assertStringNotContainsString('UTF-8', mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE'));
        self::assertStringContainsString('<ARCC001>', mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE'));
    }

    public function test_payload_api_emite_field_map_sem_nulos(): void
    {
        $payload = PayloadApi::arcc001(new OperacaoInput(
            identdPartAdmdo: '62313268',
            numCpf: '52998224725',
            tpEmpregador: '3',
            numContrato: 'CTR-1',
            sitRegistro: 'A',
            tpEvento: '2',
            dtEvento: '2026-06-20',
            dtLiquidacaoContrato: '2026-05-01',
            canalLiquidacao: '1',
            tpLiquidacao: '1',
        ));

        self::assertSame('52998224725', $payload['NumCPF']);
        self::assertSame('1', $payload['CanalLiquidacao']);
        self::assertArrayNotHasKey('NumBeneficio', $payload);
        self::assertArrayNotHasKey('DtContratoOrigem', $payload);
    }

    /**
     * @return list<string> the element tag names inside the first group, in order
     */
    private function tagsDoGrupo(string $xml, string $raiz, string $grupo): array
    {
        $dom = new DOMDocument;
        $dom->loadXML($xml);

        self::assertSame($raiz, $dom->documentElement?->nodeName);

        $primeiroGrupo = $dom->getElementsByTagName($grupo)->item(0);
        self::assertNotNull($primeiroGrupo);

        $tags = [];
        foreach ($primeiroGrupo->childNodes as $filho) {
            if ($filho instanceof \DOMElement) {
                $tags[] = $filho->nodeName;
            }
        }

        return $tags;
    }
}
