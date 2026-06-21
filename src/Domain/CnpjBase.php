<?php

declare(strict_types=1);

namespace Srcc\Domain;

use InvalidArgumentException;

/**
 * The 8-digit CNPJ base (spec type CNPJBase: `[0-9]{8}`) used as the
 * administered-participant identifier. Only the root is carried — no branch or
 * check digits — so there is no checksum to verify, just the shape.
 */
final readonly class CnpjBase
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        if (! self::isValid($raw)) {
            throw new InvalidArgumentException("Invalid CNPJ base: \"{$raw}\".");
        }

        return new self($raw);
    }

    public static function isValid(string $raw): bool
    {
        return preg_match('/^\d{8}$/', $raw) === 1;
    }
}
