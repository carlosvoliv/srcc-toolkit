<?php

declare(strict_types=1);

namespace Srcc\Validation;

use Srcc\Domain\CanalLiquidacao;
use Srcc\Domain\Contrato;
use Srcc\Domain\DataSrcc;
use Srcc\Domain\OperacaoInput;
use Srcc\Domain\SituacaoRegistro;
use Srcc\Domain\TipoEvento;
use Srcc\Domain\TipoLiquidacao;

/**
 * The ARCC001 oracle: runs the spec §11/§12 rules over an {@see OperacaoInput}
 * and accumulates every {@see Violacao} (it never stops at the first), so the
 * operator sees all that's wrong at once.
 *
 * The two retro/gap windows (ERCC0027, ERCC0032) are operational parameters not
 * fixed by the public manual, so they are opt-in via the constructor and
 * skipped when unset.
 */
final class ValidadorArcc001
{
    use ChecagensComuns;

    public function __construct(
        private readonly ?int $maxDiasRetroagir = null,
        private readonly ?int $maxDiasEventoOrigem = null,
    ) {}

    /** @return list<Violacao> */
    public function validar(OperacaoInput $op, ?DataSrcc $hoje = null): array
    {
        $hoje ??= DataSrcc::fromString(date('Y-m-d'));
        $v = new Violacoes;

        $this->checarIdentdPartAdmdo($op->identdPartAdmdo, $v);
        $this->checarCpf($op->numCpf, $v);
        $empregador = $this->checarTipoEmpregador($op->tpEmpregador, $v);
        $this->checarBeneficio($op->numBeneficio, $empregador, $v);
        $this->checarMatricula($op->numMatricula, $v);

        $this->checarContrato($op->numContrato, $v);
        $this->checarSituacao($op->sitRegistro, $v);
        $evento = $this->checarTipoEvento($op->tpEvento, $v);

        $dtEvento = $this->checarDtEvento($op->dtEvento, $hoje, $v);
        $dtOrigem = $this->checarData($op->dtContratoOrigem, 'dtContratoOrigem', $hoje, $v);
        $this->checarData($op->dtLiquidacaoContrato, 'dtLiquidacaoContrato', $hoje, $v);

        $this->checarDominioCanal($op->canalLiquidacao, $v);
        $this->checarDominioTipoLiquidacao($op->tpLiquidacao, $v);

        if ($evento !== null) {
            $this->checarCondicionaisEvento($evento, $op, $v);
        }

        // Spec §12 ERCC0042: the event date may not precede the contract origin
        // date — you port/refinance *from* an older contract, so origin <= event.
        if ($dtEvento !== null && $dtOrigem !== null && $dtOrigem->isAfter($dtEvento)) {
            $v->add(CodigoErro::Ercc0042, 'dtEvento');
        }

        $this->checarJanelas($dtEvento, $dtOrigem, $hoje, $v);

        return $v->all();
    }

    /**
     * Validates a batch, adding ERCC0031 to every record that shares its
     * CPF+contract key with another in the same file.
     *
     * @param  list<OperacaoInput>  $operacoes
     * @return array<int, list<Violacao>> keyed by the operation's index
     */
    public function validarLote(array $operacoes, ?DataSrcc $hoje = null): array
    {
        $porIndice = [];
        $contagem = [];

        foreach ($operacoes as $i => $op) {
            $porIndice[$i] = $this->validar($op, $hoje);
            if ($op->numCpf !== null && $op->numContrato !== null) {
                $contagem[$op->chave()][] = $i;
            }
        }

        foreach ($contagem as $indices) {
            if (count($indices) > 1) {
                foreach ($indices as $i) {
                    $porIndice[$i][] = Violacao::de(CodigoErro::Ercc0031, 'numContrato');
                }
            }
        }

        return $porIndice;
    }

    private function checarContrato(?string $valor, Violacoes $v): void
    {
        if ($valor === null) {
            $v->add(CodigoErro::Egen0043, 'numContrato');
        } elseif (! Contrato::isValid($valor)) {
            $v->add(CodigoErro::Ercc0040, 'numContrato');
        }
    }

    private function checarSituacao(?string $valor, Violacoes $v): void
    {
        if ($valor === null) {
            $v->add(CodigoErro::Egen0043, 'sitRegistro');
        } elseif (SituacaoRegistro::tryFromCodigo($valor) === null) {
            $v->add(CodigoErro::Ercc0041, 'sitRegistro');
        }
    }

    private function checarTipoEvento(?string $valor, Violacoes $v): ?TipoEvento
    {
        if ($valor === null) {
            $v->add(CodigoErro::Egen0043, 'tpEvento');

            return null;
        }

        $evento = TipoEvento::tryFromCodigo($valor);
        if ($evento === null) {
            $v->add(CodigoErro::Ercc0020, 'tpEvento');
        }

        return $evento;
    }

    private function checarDtEvento(?string $raw, DataSrcc $hoje, Violacoes $v): ?DataSrcc
    {
        if ($raw === null) {
            $v->add(CodigoErro::Egen0043, 'dtEvento');

            return null;
        }

        return $this->checarData($raw, 'dtEvento', $hoje, $v);
    }

    private function checarDominioCanal(?string $valor, Violacoes $v): void
    {
        if ($valor !== null && CanalLiquidacao::tryFromCodigo($valor) === null) {
            $v->add(CodigoErro::Ercc0019, 'canalLiquidacao');
        }
    }

    private function checarDominioTipoLiquidacao(?string $valor, Violacoes $v): void
    {
        if ($valor !== null && TipoLiquidacao::tryFromCodigo($valor) === null) {
            $v->add(CodigoErro::Ercc0033, 'tpLiquidacao');
        }
    }

    private function checarCondicionaisEvento(TipoEvento $evento, OperacaoInput $op, Violacoes $v): void
    {
        $temCanal = $op->canalLiquidacao !== null;
        $temTpLiq = $op->tpLiquidacao !== null;
        $temDtLiq = $op->dtLiquidacaoContrato !== null;
        $temDtOrigem = $op->dtContratoOrigem !== null;

        match ($evento) {
            TipoEvento::Portabilidade => $this->regrasPortabilidade($temDtOrigem, $temTpLiq, $temDtLiq, $temCanal, $v),
            TipoEvento::Refinanciamento => $this->regrasRefinanciamento($temDtOrigem, $temTpLiq, $temDtLiq, $temCanal, $v),
            TipoEvento::LiquidacaoAntecipada => $this->regrasLiquidacaoAntecipada($temDtOrigem, $temTpLiq, $temDtLiq, $temCanal, $v),
        };
    }

    private function regrasPortabilidade(bool $temDtOrigem, bool $temTpLiq, bool $temDtLiq, bool $temCanal, Violacoes $v): void
    {
        if (! $temDtOrigem) {
            $v->add(CodigoErro::Ercc0021, 'dtContratoOrigem');
        }
        if ($temTpLiq) {
            $v->add(CodigoErro::Ercc0029, 'tpLiquidacao');
        }
        if ($temDtLiq) {
            $v->add(CodigoErro::Ercc0035, 'dtLiquidacaoContrato');
        }
        if ($temCanal) {
            $v->add(CodigoErro::Ercc0037, 'canalLiquidacao');
        }
    }

    private function regrasRefinanciamento(bool $temDtOrigem, bool $temTpLiq, bool $temDtLiq, bool $temCanal, Violacoes $v): void
    {
        if (! $temDtOrigem) {
            $v->add(CodigoErro::Ercc0022, 'dtContratoOrigem');
        }
        if ($temTpLiq) {
            $v->add(CodigoErro::Ercc0030, 'tpLiquidacao');
        }
        if ($temDtLiq) {
            $v->add(CodigoErro::Ercc0036, 'dtLiquidacaoContrato');
        }
        if ($temCanal) {
            $v->add(CodigoErro::Ercc0038, 'canalLiquidacao');
        }
    }

    private function regrasLiquidacaoAntecipada(bool $temDtOrigem, bool $temTpLiq, bool $temDtLiq, bool $temCanal, Violacoes $v): void
    {
        if (! $temDtLiq) {
            $v->add(CodigoErro::Ercc0023, 'dtLiquidacaoContrato');
        }
        if (! $temCanal) {
            $v->add(CodigoErro::Ercc0024, 'canalLiquidacao');
        }
        if (! $temTpLiq) {
            $v->add(CodigoErro::Ercc0034, 'tpLiquidacao');
        }
        if ($temDtOrigem) {
            $v->add(CodigoErro::Ercc0028, 'dtContratoOrigem');
        }
    }

    private function checarJanelas(?DataSrcc $dtEvento, ?DataSrcc $dtOrigem, DataSrcc $hoje, Violacoes $v): void
    {
        if ($this->maxDiasRetroagir !== null && $dtEvento !== null) {
            $dias = (int) $hoje->toDateTime()->diff($dtEvento->toDateTime())->days;
            if ($dtEvento->isAfter($hoje) === false && $dias > $this->maxDiasRetroagir) {
                $v->add(CodigoErro::Ercc0027, 'dtEvento');
            }
        }

        if ($this->maxDiasEventoOrigem !== null && $dtEvento !== null && $dtOrigem !== null) {
            $dias = (int) $dtOrigem->toDateTime()->diff($dtEvento->toDateTime())->days;
            if ($dias > $this->maxDiasEventoOrigem) {
                $v->add(CodigoErro::Ercc0032, 'dtEvento');
            }
        }
    }
}
