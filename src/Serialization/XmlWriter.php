<?php

declare(strict_types=1);

namespace Srcc\Serialization;

use DOMDocument;
use Srcc\Domain\ConsultaInput;
use Srcc\Domain\OperacaoInput;

/**
 * Serializes operations to the SRCC XML layouts — `<ARCC001>` (§8.1.1) and
 * `<ARCC002>` (§8.2.1). Fields are emitted in the layout's order and optional
 * fields are omitted when null. Output is UTF-8; convert with {@see Encoding}
 * for the UTF-16BE file channel.
 */
final class XmlWriter
{
    /** @param list<OperacaoInput> $operacoes */
    public function arcc001(array $operacoes): string
    {
        $grupos = array_map(static fn (OperacaoInput $o): array => [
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
        ], $operacoes);

        return $this->montar('ARCC001', 'Grupo_ARCC001_DadOper', $grupos);
    }

    /** @param list<ConsultaInput> $consultas */
    public function arcc002(array $consultas): string
    {
        $grupos = array_map(static fn (ConsultaInput $c): array => [
            'IdentdPartAdmdo' => $c->identdPartAdmdo,
            'NumCPF' => $c->numCpf,
            'TpEmpregador' => $c->tpEmpregador,
            'NumBeneficio' => $c->numBeneficio,
            'NumMatricula' => $c->numMatricula,
            'DtBaseConsulta' => $c->dtBaseConsulta,
        ], $consultas);

        return $this->montar('ARCC002', 'Grupo_ARCC002_ConsServ', $grupos);
    }

    /** @param list<array<string, string|null>> $grupos */
    private function montar(string $raiz, string $grupo, array $grupos): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $root = $dom->createElement($raiz);
        $dom->appendChild($root);

        foreach ($grupos as $campos) {
            $no = $dom->createElement($grupo);
            foreach ($campos as $tag => $valor) {
                if ($valor !== null) {
                    $elemento = $dom->createElement($tag);
                    $elemento->appendChild($dom->createTextNode($valor));
                    $no->appendChild($elemento);
                }
            }
            $root->appendChild($no);
        }

        return (string) $dom->saveXML();
    }
}
