<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;

final class NormalizerTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function examples(): iterable
    {
        yield 'plain' => ['Arusha', 'arusha'];
        yield 'upper case' => ['ARUSHA', 'arusha'];
        yield 'apostrophe' => ["Ng'apa", 'ngapa'];
        yield 'typographic apostrophe' => ["NG\u{2019}APA", 'ngapa'];
        yield 'modifier apostrophe' => ["Hanang\u{02BC}", 'hanang'];
        yield 'hyphens' => ['dar-es-salaam', 'dar es salaam'];
        yield 'quotes' => ['Dule "B"', 'dule b'];
        yield 'accents' => ['São Tomé', 'sao tome'];
        yield 'combining accent' => ["Sa\u{0303}o", 'sao'];
        yield 'ligature' => ['Æther', 'aether'];
        yield 'surrounding and repeated spaces' => ["  Maji \t ya\n Chai ", 'maji ya chai'];
        yield 'digits' => ['Kata 12B', 'kata 12b'];
        yield 'no Latin letters' => ['日本', ''];
        yield 'empty' => ['', ''];
        yield 'only punctuation' => ["-'\"  ", ''];
    }

    #[DataProvider('examples')]
    public function testExamples(string $value, string $expected): void
    {
        self::assertSame($expected, TanzaniaGeo::searchKey($value));
    }

    /**
     * The byte-wise implementation against a literal, character-by-character
     * reading of the contract, for every code point of the Basic Multilingual
     * Plane and a few beyond it.
     */
    public function testAgreesWithALiteralImplementationOfTheContractForEveryCodePoint(): void
    {
        /** @var array<string, string> $fold */
        $fold = Canonical::read('search-fold.json')['map'];
        self::assertCount(176, $fold);

        $codePoints = [...range(0, 0xD7FF), ...range(0xE000, 0xFFFF), 0x1F600, 0x10FFFF];
        foreach ($codePoints as $code) {
            $character = mb_chr($code, 'UTF-8');
            $value = "A{$character}b";
            self::assertSame(self::literal($value, $fold), TanzaniaGeo::searchKey($value), sprintf('U+%04X', $code));
        }
    }

    public function testIsIdempotent(): void
    {
        foreach (TanzaniaGeo::getAllLocations() as $location) {
            $key = TanzaniaGeo::searchKey($location->name);
            self::assertSame($key, TanzaniaGeo::searchKey($key));
            self::assertMatchesRegularExpression('/^[a-z0-9]+( [a-z0-9]+)*$/', $key);
        }
    }

    public function testInputThatIsNotValidUtf8IsNotAnError(): void
    {
        self::assertSame('arusha', TanzaniaGeo::searchKey("\xFFArusha\xC3"));
        self::assertSame('a b', TanzaniaGeo::searchKey("a\xC3\x28b"));
        self::assertSame('a b', TanzaniaGeo::searchKey("a\x00b"));
        self::assertSame([], TanzaniaGeo::searchWards("\xFF\xFE"));
        self::assertNull(TanzaniaGeo::getRegionByName("\xC3"));
    }

    public function testDoesNotDependOnTheLocale(): void
    {
        $before = setlocale(LC_ALL, '0');
        self::assertIsString($before);
        // In a Turkish locale, locale-aware lower-casing turns "I" into a dotless i.
        $turkish = setlocale(LC_ALL, 'tr_TR.UTF-8', 'tr_TR.utf8', 'tr_TR');

        try {
            self::assertSame('ilala', TanzaniaGeo::searchKey('ILALA'));
            self::assertSame('TZ-DIS-DAR-ES-SALAAM-ILALA', TanzaniaGeo::getDistrictByName('ILALA')?->id);
        } finally {
            setlocale(LC_ALL, $before);
        }
        if ($turkish === false) {
            self::markTestIncomplete('The tr_TR locale is not installed, so only the default locale was tested.');
        }
    }

    /**
     * The five steps of docs/api-contract.md, one at a time.
     *
     * @param array<string, string> $fold
     */
    private static function literal(string $value, array $fold): string
    {
        $out = '';
        foreach (mb_str_split($value, 1, 'UTF-8') as $character) {
            $code = mb_ord($character, 'UTF-8');
            if ($code >= 0x0300 && $code <= 0x036F) {
                continue;                                                    // 1
            }
            $character = $fold[$character] ?? $character;                    // 2
            $character = strtr($character, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');  // 3
            if (in_array($character, ["'", '"', '‘', '’', 'ʼ', '`', '´'], true)) {
                continue;                                                    // 4
            }
            $out .= $character;
        }

        return trim((string) preg_replace('/[^a-z0-9]+/u', ' ', $out), ' ');  // 5
    }
}
