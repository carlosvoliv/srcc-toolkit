<?php

declare(strict_types=1);

namespace Srcc\Tests\Domain;

use PHPUnit\Framework\TestCase;
use Srcc\Domain\CanalLiquidacao;
use Srcc\Domain\SituacaoRegistro;
use Srcc\Domain\TipoEmpregador;
use Srcc\Domain\TipoEvento;
use Srcc\Domain\TipoLiquidacao;

final class EnumsTest extends TestCase
{
    public function test_domain_codes_map_to_cases(): void
    {
        self::assertSame(TipoEmpregador::Inss, TipoEmpregador::tryFromCodigo('1'));
        self::assertSame(TipoEvento::LiquidacaoAntecipada, TipoEvento::tryFromCodigo('2'));
        self::assertSame(CanalLiquidacao::Outros, CanalLiquidacao::tryFromCodigo('4'));
        self::assertSame(TipoLiquidacao::Total, TipoLiquidacao::tryFromCodigo('1'));
        self::assertSame(SituacaoRegistro::Inativo, SituacaoRegistro::tryFromCodigo('I'));
    }

    public function test_out_of_domain_and_null_yield_null(): void
    {
        self::assertNull(TipoEmpregador::tryFromCodigo('9'));
        self::assertNull(TipoEvento::tryFromCodigo(null));
        self::assertNull(CanalLiquidacao::tryFromCodigo('0'));
        self::assertNull(SituacaoRegistro::tryFromCodigo('X'));
    }

    public function test_every_case_has_a_label(): void
    {
        foreach (
            [
                ...TipoEmpregador::cases(),
                ...TipoEvento::cases(),
                ...CanalLiquidacao::cases(),
                ...TipoLiquidacao::cases(),
                ...SituacaoRegistro::cases(),
            ] as $case
        ) {
            self::assertNotSame('', $case->label());
        }
    }
}
