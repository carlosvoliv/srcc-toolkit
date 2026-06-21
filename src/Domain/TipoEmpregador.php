<?php

declare(strict_types=1);

namespace Srcc\Domain;

/** Employer type of the borrower (spec §11.4). */
enum TipoEmpregador: string
{
    case Inss = '1';
    case Publico = '2';
    case Privado = '3';

    public function label(): string
    {
        return match ($this) {
            self::Inss => 'INSS',
            self::Publico => 'Público',
            self::Privado => 'Privado',
        };
    }

    public static function tryFromCodigo(?string $codigo): ?self
    {
        return $codigo === null ? null : self::tryFrom($codigo);
    }
}
