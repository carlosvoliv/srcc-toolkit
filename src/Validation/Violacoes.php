<?php

declare(strict_types=1);

namespace Srcc\Validation;

/** A small accumulator so rules can record every violation, not just the first. */
final class Violacoes
{
    /** @var list<Violacao> */
    private array $itens = [];

    public function add(CodigoErro $codigo, string $campo): void
    {
        $this->itens[] = Violacao::de($codigo, $campo);
    }

    /** @return list<Violacao> */
    public function all(): array
    {
        return $this->itens;
    }
}
