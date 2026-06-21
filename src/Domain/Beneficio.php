<?php

declare(strict_types=1);

namespace Srcc\Domain;

use InvalidArgumentException;

/** INSS benefit number (spec type Beneficio: `[0-9]{10}`, exactly 10 digits). */
final readonly class Beneficio
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        if (! self::isValid($raw)) {
            throw new InvalidArgumentException("Invalid benefit number: \"{$raw}\".");
        }

        return new self($raw);
    }

    public static function isValid(string $raw): bool
    {
        return preg_match('/^\d{10}$/', $raw) === 1;
    }
}
