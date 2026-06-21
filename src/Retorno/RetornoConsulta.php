<?php

declare(strict_types=1);

namespace Srcc\Retorno;

/**
 * One line of an ARCC002RET return. Accepted consultations carry the answer —
 * `SitConsulta` (Indr S/N: is there a restriction?), the expiration window and
 * the most restrictive event; rejected ones carry the `CodErro`.
 */
final readonly class RetornoConsulta
{
    public function __construct(
        public bool $aceito,
        public ?string $numCpf,
        public ?string $sitConsulta,
        public ?string $prazoExpiracao,
        public ?string $tpEvento,
        public ?string $codErro,
    ) {}
}
