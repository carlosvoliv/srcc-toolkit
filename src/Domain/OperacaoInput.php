<?php

declare(strict_types=1);

namespace Srcc\Domain;

use Srcc\Validation\ValidadorArcc001;

/**
 * One ARCC001 operation as it arrives from a source (CSV, manual entry or a
 * database feed) — raw, possibly-invalid strings the operator still has to
 * correct. The validator reads this shape; only once it is clean is it turned
 * into the strict, serializable message.
 *
 * @see ValidadorArcc001
 */
final readonly class OperacaoInput
{
    public function __construct(
        public ?string $identdPartAdmdo = null,
        public ?string $numCpf = null,
        public ?string $tpEmpregador = null,
        public ?string $numBeneficio = null,
        public ?string $numMatricula = null,
        public ?string $numContrato = null,
        public ?string $sitRegistro = null,
        public ?string $tpEvento = null,
        public ?string $dtEvento = null,
        public ?string $dtContratoOrigem = null,
        public ?string $dtLiquidacaoContrato = null,
        public ?string $canalLiquidacao = null,
        public ?string $tpLiquidacao = null,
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
            numContrato: self::str($row, 'numContrato'),
            sitRegistro: self::str($row, 'sitRegistro'),
            tpEvento: self::str($row, 'tpEvento'),
            dtEvento: self::str($row, 'dtEvento'),
            dtContratoOrigem: self::str($row, 'dtContratoOrigem'),
            dtLiquidacaoContrato: self::str($row, 'dtLiquidacaoContrato'),
            canalLiquidacao: self::str($row, 'canalLiquidacao'),
            tpLiquidacao: self::str($row, 'tpLiquidacao'),
        );
    }

    /** A stable key for duplicate detection within a file (CPF + contract). */
    public function chave(): string
    {
        return ($this->numCpf ?? '').'|'.($this->numContrato ?? '');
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
