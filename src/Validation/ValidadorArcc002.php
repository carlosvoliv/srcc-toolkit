<?php

declare(strict_types=1);

namespace Srcc\Validation;

use Srcc\Domain\ConsultaInput;
use Srcc\Domain\DataSrcc;

/**
 * The ARCC002 oracle: a consultation only identifies the client and a reference
 * date, so it reuses the shared identity/employer/benefit checks plus the
 * mandatory, not-in-the-future base date — none of ARCC001's event/settlement
 * conditional rules apply.
 */
final class ValidadorArcc002
{
    use ChecagensComuns;

    /** @return list<Violacao> */
    public function validar(ConsultaInput $consulta, ?DataSrcc $hoje = null): array
    {
        $hoje ??= DataSrcc::fromString(date('Y-m-d'));
        $v = new Violacoes;

        $this->checarIdentdPartAdmdo($consulta->identdPartAdmdo, $v);
        $this->checarCpf($consulta->numCpf, $v);
        $empregador = $this->checarTipoEmpregador($consulta->tpEmpregador, $v);
        $this->checarBeneficio($consulta->numBeneficio, $empregador, $v);
        $this->checarMatricula($consulta->numMatricula, $v);

        if ($consulta->dtBaseConsulta === null) {
            $v->add(CodigoErro::Egen0043, 'dtBaseConsulta');
        } else {
            $this->checarData($consulta->dtBaseConsulta, 'dtBaseConsulta', $hoje, $v);
        }

        return $v->all();
    }
}
