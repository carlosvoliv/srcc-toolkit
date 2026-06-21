<?php

declare(strict_types=1);

namespace Srcc\Domain;

/** Settlement type (spec §11.6). Only TOTAL is accepted. */
enum TipoLiquidacao: string
{
    case Total = '1';

    public function label(): string
    {
        return 'Total';
    }

    public static function tryFromCodigo(?string $codigo): ?self
    {
        return $codigo === null ? null : self::tryFrom($codigo);
    }
}
