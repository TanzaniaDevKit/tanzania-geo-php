<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Internal;

/**
 * The search key: the normalised form used to match and sort names.
 *
 * @internal
 */
final class Normalizer
{
    /** @var array<string, string>|null */
    private static ?array $map = null;

    /**
     * Works on bytes, so it needs neither mbstring nor intl, and input that is
     * not valid UTF-8 is handled (its stray bytes act as separators) rather
     * than rejected.
     */
    public static function searchKey(string $value): string
    {
        // Steps 1 to 4 of the contract, in one pass. Step 5: every run of
        // anything else becomes one space. A multi-byte character is a run of
        // bytes outside a-z0-9, so the byte-wise pattern is exact.
        $folded = strtr($value, self::$map ??= self::buildMap());

        return trim((string) preg_replace('/[^a-z0-9]++/', ' ', $folded), ' ');
    }

    /**
     * One replacement table for:
     *   1. delete combining marks U+0300-U+036F
     *   2. replace accented Latin letters using the fold table
     *   3. lower-case A-Z (ASCII only)
     *   4. delete apostrophes and quotation marks
     *
     * strtr() matches whole UTF-8 sequences and never rescans its output, so
     * one pass gives the same result as the four steps in order.
     *
     * @return array<string, string>
     */
    private static function buildMap(): array
    {
        $map = [];
        foreach (Data\Fold::MAP as $character => $replacement) {
            $map[$character] = strtolower($replacement);
        }
        for ($code = 0x41; $code <= 0x5A; $code++) {
            $map[chr($code)] = chr($code + 0x20);
        }
        for ($code = 0x0300; $code <= 0x036F; $code++) {
            $map[chr(0xC0 | ($code >> 6)) . chr(0x80 | ($code & 0x3F))] = '';
        }
        foreach (["'", '"', "\u{2018}", "\u{2019}", "\u{02BC}", '`', "\u{00B4}"] as $quote) {
            $map[$quote] = '';
        }

        return $map;
    }
}
