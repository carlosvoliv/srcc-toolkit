<?php

declare(strict_types=1);

namespace Srcc\Validation;

/**
 * A single rule violation: its {@see CodigoErro}, the field it concerns and a
 * human message. Field-scoped so the UI can point the operator at exactly what
 * to fix before re-sending.
 */
final readonly class Violacao
{
    public function __construct(
        public CodigoErro $codigo,
        public string $campo,
        public string $mensagem,
    ) {}

    public static function de(CodigoErro $codigo, string $campo): self
    {
        return new self($codigo, $campo, $codigo->mensagem());
    }
}
