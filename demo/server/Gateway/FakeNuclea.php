<?php

declare(strict_types=1);

namespace Demo\Gateway;

/**
 * Stand-in for the Núclea registry: it returns an ARCC001RET for the sent
 * operations. Everything is accepted except inactivations (SitRegistro = I),
 * rejected with ERCC0039 — a registry-side error ("no active record to
 * inactivate") that pre-send validation cannot catch, so the return parser and
 * reconciliation have something real to do.
 *
 * @param  list<array{numCpf:?string,numContrato:?string,sitRegistro:?string}>  $operacoes
 */
final class FakeNuclea
{
    /** @param list<array{numCpf:?string,numContrato:?string,sitRegistro:?string}> $operacoes */
    public function processar(array $operacoes): string
    {
        $aceitos = '';
        $recusados = '';

        foreach ($operacoes as $op) {
            $cpf = $op['numCpf'] ?? '';
            $contrato = $op['numContrato'] ?? '';

            if (($op['sitRegistro'] ?? 'A') === 'I') {
                $recusados .= "<Grupo_ARCC001RET_DadOperRecsdo><NumCPF>{$cpf}</NumCPF>"
                    ."<NumContrato>{$contrato}</NumContrato><CodErro>ERCC0039</CodErro></Grupo_ARCC001RET_DadOperRecsdo>";
            } else {
                $aceitos .= "<Grupo_ARCC001RET_DadOperActo><NumCPF>{$cpf}</NumCPF>"
                    ."<NumContrato>{$contrato}</NumContrato></Grupo_ARCC001RET_DadOperActo>";
            }
        }

        return '<?xml version="1.0" encoding="UTF-8"?><ARCC001RET>'.$aceitos.$recusados.'</ARCC001RET>';
    }
}
