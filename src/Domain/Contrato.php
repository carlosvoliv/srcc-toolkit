<?php

declare(strict_types=1);

namespace Srcc\Domain;

use InvalidArgumentException;

/**
 * Operation contract number (spec type Contrato: 1–50 chars; only letters,
 * digits and the characters `-`, `\`, `/`, `_`, `.` are allowed).
 */
final readonly class Contrato
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        if (! self::isValid($raw)) {
            throw new InvalidArgumentException("Invalid contract number: \"{$raw}\".");
        }

        return new self($raw);
    }

    public static function isValid(string $raw): bool
    {
        return preg_match('#^[A-Za-z0-9\-\\\\/_.]{1,50}$#', $raw) === 1;
    }
}
