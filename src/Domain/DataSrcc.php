<?php

declare(strict_types=1);

namespace Srcc\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * A date in the SRCC layout format (spec type Data: `AAAA-MM-DD`). Validates
 * both the shape and that it is a real calendar date.
 */
final readonly class DataSrcc
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        if (! self::isValid($raw)) {
            throw new InvalidArgumentException("Invalid date: \"{$raw}\" (expected AAAA-MM-DD).");
        }

        return new self($raw);
    }

    public static function isValid(string $raw): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m) !== 1) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public function toDateTime(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->value);
    }

    public function isAfter(self $other): bool
    {
        return $this->value > $other->value; // ISO dates sort lexicographically
    }
}
