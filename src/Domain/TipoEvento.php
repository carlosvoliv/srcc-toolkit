<?php

declare(strict_types=1);

namespace Srcc\Domain;

/** Operation event type (spec §11.5). */
enum TipoEvento: string
{
    case Portabilidade = '1';
    case LiquidacaoAntecipada = '2';
    case Refinanciamento = '3';

    public function label(): string
    {
        return match ($this) {
            self::Portabilidade => 'Portabilidade com parcela reduzida',
            self::LiquidacaoAntecipada => 'Liquidação antecipada',
            self::Refinanciamento => 'Refinanciamento decorrente de portabilidade com parcela reduzida',
        };
    }

    public static function tryFromCodigo(?string $codigo): ?self
    {
        return $codigo === null ? null : self::tryFrom($codigo);
    }
}
