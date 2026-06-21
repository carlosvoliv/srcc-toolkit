<?php

declare(strict_types=1);

namespace Srcc\Tests\Retorno;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Srcc\Retorno\RetParser;

final class RetParserTest extends TestCase
{
    public function test_arcc001ret_separa_aceitos_e_recusados(): void
    {
        $xml = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <ARCC001RET>
          <Grupo_ARCC001RET_DadOperActo>
            <IdentdPartAdmdo>62313268</IdentdPartAdmdo>
            <NumCPF>52998224725</NumCPF>
            <TpEmpregador>3</TpEmpregador>
            <NumContrato>CTR-1</NumContrato>
          </Grupo_ARCC001RET_DadOperActo>
          <Grupo_ARCC001RET_DadOperRecsdo>
            <IdentdPartAdmdo>62313268</IdentdPartAdmdo>
            <NumCPF>11144477735</NumCPF>
            <TpEmpregador>1</TpEmpregador>
            <NumContrato>CTR-2</NumContrato>
            <SitRegistro>A</SitRegistro>
            <TpEvento>2</TpEvento>
            <DtEvento>2026-06-01</DtEvento>
            <CodErro>ERCC0018</CodErro>
          </Grupo_ARCC001RET_DadOperRecsdo>
        </ARCC001RET>
        XML;

        $itens = (new RetParser)->arcc001($xml);

        self::assertCount(2, $itens);

        self::assertTrue($itens[0]->aceito);
        self::assertSame('CTR-1', $itens[0]->numContrato);
        self::assertNull($itens[0]->codErro);
        self::assertSame('52998224725|CTR-1', $itens[0]->chave());

        self::assertFalse($itens[1]->aceito);
        self::assertSame('ERCC0018', $itens[1]->codErro);
        self::assertSame('11144477735|CTR-2', $itens[1]->chave());
    }

    public function test_arcc002ret_traz_situacao_e_codigo(): void
    {
        $xml = <<<'XML'
        <ARCC002RET>
          <Grupo_ARCC002RET_ConsServActo>
            <NumCPF>52998224725</NumCPF>
            <DtBaseConsulta>2026-06-01</DtBaseConsulta>
            <SitConsulta>S</SitConsulta>
            <PrazoExpiracao>30</PrazoExpiracao>
            <TpEvento>1</TpEvento>
          </Grupo_ARCC002RET_ConsServActo>
          <Grupo_ARCC002RET_ConsServRecsdo>
            <NumCPF>11144477735</NumCPF>
            <CodErro>ERCC0007</CodErro>
          </Grupo_ARCC002RET_ConsServRecsdo>
        </ARCC002RET>
        XML;

        $itens = (new RetParser)->arcc002($xml);

        self::assertCount(2, $itens);
        self::assertTrue($itens[0]->aceito);
        self::assertSame('S', $itens[0]->sitConsulta);
        self::assertSame('30', $itens[0]->prazoExpiracao);
        self::assertFalse($itens[1]->aceito);
        self::assertSame('ERCC0007', $itens[1]->codErro);
    }

    public function test_tolera_lixo_antes_do_xml(): void
    {
        $xml = "Array\n(\n  [SERVER] => dump\n)\n<ARCC001RET><Grupo_ARCC001RET_DadOperActo><NumCPF>52998224725</NumCPF><NumContrato>CTR-1</NumContrato></Grupo_ARCC001RET_DadOperActo></ARCC001RET>";

        $itens = (new RetParser)->arcc001($xml);

        self::assertCount(1, $itens);
        self::assertTrue($itens[0]->aceito);
    }

    public function test_conteudo_invalido_lanca(): void
    {
        $this->expectException(RuntimeException::class);
        (new RetParser)->arcc001('sem xml nenhum aqui');
    }
}
