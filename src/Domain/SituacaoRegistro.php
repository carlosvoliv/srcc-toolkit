<?php

declare(strict_types=1);

namespace Srcc\Domain;

/** Record status (spec §11.3): A = include/update, I = remove. */
enum SituacaoRegistro: string
{
    case Ativo = 'A';
    case Inativo = 'I';

    public function label(): string
    {
        return match ($this) {
            self::Ativo => 'Ativo (inclusão/alteração)',
            self::Inativo => 'Inativo (remoção)',
        };
    }

    public static function tryFromCodigo(?string $codigo): ?self
    {
        return $codigo === null ? null : self::tryFrom($codigo);
    }
}
