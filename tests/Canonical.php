<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Tests;

/**
 * Reads the vendored canonical dataset and fixtures (./data), which the tests
 * compare the library against.
 */
final class Canonical
{
    public const ROOT = __DIR__ . '/..';

    /** @return array<array-key, mixed> */
    public static function read(string $name): array
    {
        $text = file_get_contents(self::ROOT . "/data/{$name}");
        if ($text === false) {
            throw new \RuntimeException("cannot read data/{$name}");
        }
        $value = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($value)) {
            throw new \RuntimeException("data/{$name} is not a JSON array or object");
        }

        return $value;
    }

    /**
     * The canonical records of one file, as decoded JSON objects.
     *
     * @param 'regions'|'districts'|'wards' $level
     *
     * @return list<array<string, string|null>>
     */
    public static function records(string $level): array
    {
        /** @var list<array<string, string|null>> $records */
        $records = self::read("{$level}.json");

        return $records;
    }

    /** @return list<array<string, string|null>> */
    public static function all(): array
    {
        return [...self::records('regions'), ...self::records('districts'), ...self::records('wards')];
    }
}
