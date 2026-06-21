<?php

declare(strict_types=1);

namespace Srcc\Domain;

use InvalidArgumentException;

/**
 * Brazilian individual taxpayer id (spec type CPF: numeric, 11 positions).
 * Validates length and the two check digits; rejects repeated-digit sequences.
 */
final readonly class Cpf
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        if (! self::isValid($raw)) {
            throw new InvalidArgumentException("Invalid CPF: \"{$raw}\".");
        }

        return new self($raw);
    }

    public static function isValid(string $raw): bool
    {
        if (preg_match('/^\d{11}$/', $raw) !== 1) {
            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $raw) === 1) {
            return false;
        }

        foreach ([9, 10] as $position) {
            $sum = 0;
            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $raw[$i] * (($position + 1) - $i);
            }
            $check = (10 * $sum) % 11 % 10;
            if ($check !== (int) $raw[$position]) {
                return false;
            }
        }

        return true;
    }
}
