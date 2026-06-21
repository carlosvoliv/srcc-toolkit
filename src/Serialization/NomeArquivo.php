<?php

declare(strict_types=1);

namespace Srcc\Serialization;

use InvalidArgumentException;
use Srcc\Domain\DataSrcc;

/**
 * The file-name convention (spec §7.1):
 * `<tipo>_<ISPBIF>_<DataRef AAAAMMDD>_<SeqIF 5 dígitos>`,
 * e.g. `ARCC001_62313268_20100510_00039`. The sequence is unique per file per
 * day (1..99999) and need not be contiguous.
 */
final class NomeArquivo
{
    public static function montar(string $tipo, string $ispbEmissor, DataSrcc $dataReferencia, int $sequencia): string
    {
        if (preg_match('/^[A-Z0-9]+$/', $tipo) !== 1) {
            throw new InvalidArgumentException("Invalid file type: \"{$tipo}\".");
        }
        if (preg_match('/^\d{8}$/', $ispbEmissor) !== 1) {
            throw new InvalidArgumentException("ISPB must be 8 digits: \"{$ispbEmissor}\".");
        }
        if ($sequencia < 1 || $sequencia > 99999) {
            throw new InvalidArgumentException("Sequence out of range (1..99999): {$sequencia}.");
        }

        $data = str_replace('-', '', $dataReferencia->value);

        return sprintf('%s_%s_%s_%05d', $tipo, $ispbEmissor, $data, $sequencia);
    }

    /** @return array{tipo: string, ispb: string, data: string, sequencia: int} */
    public static function analisar(string $nome): array
    {
        if (preg_match('/^([A-Z0-9]+)_(\d{8})_(\d{8})_(\d{5})$/', $nome, $m) !== 1) {
            throw new InvalidArgumentException("Unrecognized file name: \"{$nome}\".");
        }

        return ['tipo' => $m[1], 'ispb' => $m[2], 'data' => $m[3], 'sequencia' => (int) $m[4]];
    }
}
