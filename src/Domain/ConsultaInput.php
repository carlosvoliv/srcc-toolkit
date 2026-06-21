<?php

declare(strict_types=1);

namespace Srcc\Domain;

use Srcc\Validation\ValidadorArcc002;

/**
 * One ARCC002 consultation as it arrives from a source — raw, correctable
 * strings. ARCC002 asks the registry for the condition of a client's contracts,
 * so it carries who is being looked up (CPF + employer + benefit/registration)
 * and the reference date, but none of the event/settlement fields of ARCC001.
 *
 * @see ValidadorArcc002
 */
final readonly class ConsultaInput
{
    public function __construct(
        public ?string $identdPartAdmdo = null,
        public ?string $numCpf = null,
        public ?string $tpEmpregador = null,
        public ?string $numBeneficio = null,
        public ?string $numMatricula = null,
        public ?string $dtBaseConsulta = null,
    ) {}

    /** @param array<string, string|null> $row */
    public static function fromArray(array $row): self
    {
        return new self(
            identdPartAdmdo: self::str($row, 'identdPartAdmdo'),
            numCpf: self::str($row, 'numCpf'),
            tpEmpregador: self::str($row, 'tpEmpregador'),
            numBeneficio: self::str($row, 'numBeneficio'),
            numMatricula: self::str($row, 'numMatricula'),
            dtBaseConsulta: self::str($row, 'dtBaseConsulta'),
        );
    }

    /** @param array<string, string|null> $row */
    private static function str(array $row, string $key): ?string
    {
        $value = $row[$key] ?? null;
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
