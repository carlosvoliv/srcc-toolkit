<?php

declare(strict_types=1);

namespace Srcc\Tests\Domain;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Srcc\Domain\Beneficio;
use Srcc\Domain\CnpjBase;
use Srcc\Domain\Contrato;
use Srcc\Domain\Cpf;
use Srcc\Domain\DataSrcc;

final class ValueObjectsTest extends TestCase
{
    #[DataProvider('cpfs')]
    public function test_cpf_validity(string $raw, bool $valid): void
    {
        self::assertSame($valid, Cpf::isValid($raw));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function cpfs(): iterable
    {
        yield 'valid' => ['52998224725', true];
        yield 'valid 2' => ['11144477735', true];
        yield 'wrong check digit' => ['52998224724', false];
        yield 'all equal' => ['11111111111', false];
        yield 'too short' => ['5299822472', false];
        yield 'non numeric' => ['529.982.247-25', false];
    }

    public function test_cpf_from_string_throws_on_invalid(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Cpf::fromString('00000000000');
    }

    public function test_cnpj_base_is_eight_digits(): void
    {
        self::assertTrue(CnpjBase::isValid('62313268'));
        self::assertFalse(CnpjBase::isValid('6231326'));
        self::assertFalse(CnpjBase::isValid('623132688'));
        self::assertFalse(CnpjBase::isValid('6231326A'));
    }

    public function test_contrato_charset(): void
    {
        self::assertTrue(Contrato::isValid('CTR-2024/0001_A.1'));
        self::assertFalse(Contrato::isValid('contrato com espaço'));
        self::assertFalse(Contrato::isValid(''));
        self::assertFalse(Contrato::isValid(str_repeat('A', 51)));
    }

    public function test_beneficio_is_ten_digits(): void
    {
        self::assertTrue(Beneficio::isValid('1234567890'));
        self::assertFalse(Beneficio::isValid('123456789'));
        self::assertFalse(Beneficio::isValid('12345678901'));
    }

    #[DataProvider('datas')]
    public function test_data_validity(string $raw, bool $valid): void
    {
        self::assertSame($valid, DataSrcc::isValid($raw));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function datas(): iterable
    {
        yield 'valid' => ['2026-06-21', true];
        yield 'leap day' => ['2024-02-29', true];
        yield 'non-leap 29 feb' => ['2025-02-29', false];
        yield 'month 13' => ['2026-13-01', false];
        yield 'slashes' => ['2026/06/21', false];
        yield 'br format' => ['21-06-2026', false];
    }

    public function test_data_ordering(): void
    {
        $origem = DataSrcc::fromString('2026-01-10');
        $evento = DataSrcc::fromString('2026-06-21');

        self::assertTrue($evento->isAfter($origem));
        self::assertFalse($origem->isAfter($evento));
    }
}
