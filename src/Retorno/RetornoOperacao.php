<?php

declare(strict_types=1);

namespace Srcc\Retorno;

/**
 * One line of an ARCC001RET return: whether the operation was accepted or
 * rejected, the identity to reconcile it against the sent batch (CPF +
 * contract), and the business `CodErro` when rejected.
 */
final readonly class RetornoOperacao
{
    public function __construct(
        public bool $aceito,
        public ?string $numCpf,
        public ?string $numContrato,
        public ?string $codErro,
    ) {}

    /** Matches the key used by the sender to reconcile (CPF + contract). */
    public function chave(): string
    {
        return ($this->numCpf ?? '').'|'.($this->numContrato ?? '');
    }
}
