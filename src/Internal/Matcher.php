<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Internal;

use TanzaniaDevKit\TanzaniaGeo\Exception\AmbiguousNameException;

/**
 * Name lookup and ranked search, as specified by the API contract.
 *
 * Both work on the raw rows and return identifiers, so no record object is
 * built for a row that is not returned.
 *
 * @internal
 */
final class Matcher
{
    public const REGION = 'region';
    public const DISTRICT = 'district';
    public const WARD = 'ward';

    /**
     * Implements the ranking in the API contract.
     *
     * @param list<self::*> $levels in level order: region, district, ward
     *
     * @return list<string> identifiers, best match first
     */
    public static function search(array $levels, string $query, ?string $within, ?int $limit, bool $fuzzy): array
    {
        if ($limit !== null && $limit < 1) {
            throw new \InvalidArgumentException("limit must be 1 or more, got {$limit}");
        }
        $q = Normalizer::searchKey($query);
        if ($q === '') {
            return [];
        }
        $length = strlen($q);
        $allowed = $fuzzy ? self::tolerance($length) : 0;
        $laterWord = ' ' . $q;

        // Rows are visited in level order and, within a level, in name order.
        // Grouping by (rank, edit distance) therefore leaves every group in
        // the contract's order without a comparison sort.
        $groups = [];
        foreach ($levels as $level) {
            [$rows, $parents] = self::scope($level, $within);
            foreach ($rows as $id => $row) {
                if ($parents !== null && !isset($parents[$row[2] ?? ''])) {
                    continue;
                }
                $key = $row[1];
                if ($key === $q) {
                    $group = 0;
                } elseif (str_starts_with($key, $q)) {
                    $group = 10;
                } elseif (str_contains($key, $laterWord)) {
                    $group = 20;
                } elseif (str_contains($key, $q)) {
                    $group = 30;
                } elseif ($allowed > 0 && abs(strlen($key) - $length) <= $allowed) {
                    $distance = levenshtein($q, $key);
                    if ($distance > $allowed) {
                        continue;
                    }
                    $group = 40 + $distance;
                } else {
                    continue;
                }
                $groups[$group][] = $id;
            }
        }
        ksort($groups);
        $ids = array_merge(...array_values($groups));

        return $limit === null ? $ids : array_slice($ids, 0, $limit);
    }

    /**
     * The identifier of the single record of this level with this name, null if
     * there is none.
     *
     * @param self::* $level
     *
     * @throws AmbiguousNameException if several records share the name
     */
    public static function findByName(string $level, string $name, ?string $within): ?string
    {
        $key = Normalizer::searchKey($name);
        if ($key === '') {
            return null;
        }
        [$rows, $parents] = self::scope($level, $within);
        $matches = [];
        foreach ($rows as $id => $row) {
            if ($row[1] === $key && ($parents === null || isset($parents[$row[2] ?? '']))) {
                $matches[] = $id;
            }
        }
        if (count($matches) > 1) {
            throw new AmbiguousNameException($name, Store::locations($matches));
        }

        return $matches[0] ?? null;
    }

    /** How many edits a fuzzy match may be away, by query length. */
    private static function tolerance(int $length): int
    {
        if ($length < 4) {
            return 0;
        }

        return $length < 8 ? 1 : 2;
    }

    /**
     * The rows of a level, and the parent identifiers a row must have to lie
     * inside `$within` (null when every row qualifies).
     *
     * @param self::* $level
     *
     * @return array{0: array<string, array{0: string, 1: string, 2?: string}>, 1: array<string, true>|null}
     */
    private static function scope(string $level, ?string $within): array
    {
        if ($level === self::REGION) {
            // A region has no ancestor, so it is never inside anything.
            return $within === null ? [Data\Regions::ROWS, null] : [[], null];
        }
        if ($level === self::DISTRICT) {
            return [Data\Districts::ROWS, $within === null ? null : [$within => true]];
        }
        if ($within === null) {
            return [Data\Wards::ROWS, null];
        }
        // A ward is inside its district, and inside its district's region.
        $parents = [$within => true];
        foreach (Data\Districts::ROWS as $id => $row) {
            if ($row[2] === $within) {
                $parents[$id] = true;
            }
        }

        return [Data\Wards::ROWS, $parents];
    }
}
