<?php

declare(strict_types=1);

namespace Srcc\Retorno;

use DOMDocument;
use DOMElement;
use RuntimeException;

/**
 * Parses the SRCC return files: ARCC001RET (§8.1.2) and ARCC002RET (§8.2.2).
 * Each splits into an accepted group and a rejected group (the latter carrying
 * `CodErro`). Tolerant of leading noise some gateways prepend before the XML.
 */
final class RetParser
{
    /** @return list<RetornoOperacao> */
    public function arcc001(string $xml): array
    {
        $dom = $this->carregar($xml);
        $itens = [];

        foreach ($this->grupos($dom, 'Grupo_ARCC001RET_DadOperActo') as $g) {
            $itens[] = new RetornoOperacao(true, $this->texto($g, 'NumCPF'), $this->texto($g, 'NumContrato'), null);
        }
        foreach ($this->grupos($dom, 'Grupo_ARCC001RET_DadOperRecsdo') as $g) {
            $itens[] = new RetornoOperacao(false, $this->texto($g, 'NumCPF'), $this->texto($g, 'NumContrato'), $this->texto($g, 'CodErro'));
        }

        return $itens;
    }

    /** @return list<RetornoConsulta> */
    public function arcc002(string $xml): array
    {
        $dom = $this->carregar($xml);
        $itens = [];

        foreach ($this->grupos($dom, 'Grupo_ARCC002RET_ConsServActo') as $g) {
            $itens[] = new RetornoConsulta(
                aceito: true,
                numCpf: $this->texto($g, 'NumCPF'),
                sitConsulta: $this->texto($g, 'SitConsulta'),
                prazoExpiracao: $this->texto($g, 'PrazoExpiracao'),
                tpEvento: $this->texto($g, 'TpEvento'),
                codErro: null,
            );
        }
        foreach ($this->grupos($dom, 'Grupo_ARCC002RET_ConsServRecsdo') as $g) {
            $itens[] = new RetornoConsulta(
                aceito: false,
                numCpf: $this->texto($g, 'NumCPF'),
                sitConsulta: null,
                prazoExpiracao: null,
                tpEvento: null,
                codErro: $this->texto($g, 'CodErro'),
            );
        }

        return $itens;
    }

    private function carregar(string $xml): DOMDocument
    {
        $dom = new DOMDocument;
        if (@$dom->loadXML($this->extrairXml($xml)) === false) {
            throw new RuntimeException('Conteúdo de retorno não é um XML válido.');
        }

        return $dom;
    }

    /** Some gateways prefix a dump before the real XML — start at the first tag. */
    private function extrairXml(string $raw): string
    {
        $pos = strpos($raw, '<');

        return $pos === false ? $raw : substr($raw, $pos);
    }

    /** @return list<DOMElement> */
    private function grupos(DOMDocument $dom, string $tag): array
    {
        $grupos = [];
        foreach ($dom->getElementsByTagName($tag) as $el) {
            if ($el instanceof DOMElement) {
                $grupos[] = $el;
            }
        }

        return $grupos;
    }

    private function texto(DOMElement $grupo, string $tag): ?string
    {
        foreach ($grupo->getElementsByTagName($tag) as $el) {
            if ($el instanceof DOMElement) {
                return $el->textContent;
            }
        }

        return null;
    }
}
