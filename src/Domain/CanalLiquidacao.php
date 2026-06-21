<?php

declare(strict_types=1);

namespace Srcc\Domain;

/** Settlement channel (spec §11.1). */
enum CanalLiquidacao: string
{
    case Boleto = '1';
    case Transferencia = '2';
    case ContaCorrente = '3';
    case Outros = '4';

    public function label(): string
    {
        return match ($this) {
            self::Boleto => 'Boleto',
            self::Transferencia => 'Transferência bancária',
            self::ContaCorrente => 'Conta corrente (débito em conta)',
            self::Outros => 'Outros',
        };
    }

    public static function tryFromCodigo(?string $codigo): ?self
    {
        return $codigo === null ? null : self::tryFrom($codigo);
    }
}
