<?php

declare(strict_types=1);

namespace Srcc\Serialization;

/**
 * SRCC files travel as XML encoded in **UTF-16BE without BOM** (spec §7.2).
 * This converts the UTF-8 XML produced by {@see XmlWriter} into those bytes,
 * re-declaring the encoding so the declaration matches the payload.
 */
final class Encoding
{
    public static function paraUtf16BeSemBom(string $xmlUtf8): string
    {
        $redeclarado = preg_replace('/encoding="UTF-8"/i', 'encoding="UTF-16"', $xmlUtf8, 1) ?? $xmlUtf8;

        // UTF-16BE (unlike UTF-16) does not prepend a byte-order mark.
        return mb_convert_encoding($redeclarado, 'UTF-16BE', 'UTF-8');
    }
}
