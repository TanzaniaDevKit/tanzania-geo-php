<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Internal;

use TanzaniaDevKit\TanzaniaGeo\District;
use TanzaniaDevKit\TanzaniaGeo\Internal\Data\Districts;
use TanzaniaDevKit\TanzaniaGeo\Internal\Data\Regions;
use TanzaniaDevKit\TanzaniaGeo\Internal\Data\Wards;
use TanzaniaDevKit\TanzaniaGeo\Location;
use TanzaniaDevKit\TanzaniaGeo\Region;
use TanzaniaDevKit\TanzaniaGeo\Ward;

/**
 * Builds record objects from the embedded rows, only for the records asked for.
 *
 * The rows are class constants (see Data\Regions and so on): constant arrays
 * keyed by identifier and already in name order. With OPcache they live in
 * shared memory, so a request pays nothing to load them and nothing is copied.
 * A level's class is autoloaded the first time that level is used.
 *
 * @internal
 */
final class Store
{
    /** @var array<string, Region> */
    private static array $regions = [];

    /** @var array<string, District> */
    private static array $districts = [];

    /** @var array<string, Ward> */
    private static array $wards = [];

    public static function region(string $id): ?Region
    {
        if (isset(self::$regions[$id])) {
            return self::$regions[$id];
        }
        $row = Regions::ROWS[$id] ?? null;

        return $row === null ? null : self::$regions[$id] = new Region($id, $row[0]);
    }

    public static function district(string $id): ?District
    {
        if (isset(self::$districts[$id])) {
            return self::$districts[$id];
        }
        $row = Districts::ROWS[$id] ?? null;

        return $row === null ? null : self::$districts[$id] = new District($id, $row[0], $row[2]);
    }

    public static function ward(string $id): ?Ward
    {
        if (isset(self::$wards[$id])) {
            return self::$wards[$id];
        }
        $row = Wards::ROWS[$id] ?? null;
        if ($row === null) {
            return null;
        }

        return self::$wards[$id] = new Ward($id, $row[0], $row[2], Districts::ROWS[$row[2]][2]);
    }

    public static function location(string $id): ?Location
    {
        return self::region($id) ?? self::district($id) ?? self::ward($id);
    }

    /**
     * @param iterable<string>|null $ids identifiers known to be regions; null for all
     *
     * @return list<Region>
     */
    public static function regions(?iterable $ids = null): array
    {
        $rows = Regions::ROWS;
        $records = [];
        foreach ($ids ?? array_keys($rows) as $id) {
            $records[] = self::$regions[$id] ??= new Region($id, $rows[$id][0]);
        }

        return $records;
    }

    /**
     * @param iterable<string>|null $ids identifiers known to be districts; null for all
     *
     * @return list<District>
     */
    public static function districts(?iterable $ids = null): array
    {
        $rows = Districts::ROWS;
        $records = [];
        foreach ($ids ?? array_keys($rows) as $id) {
            $records[] = self::$districts[$id] ??= new District($id, $rows[$id][0], $rows[$id][2]);
        }

        return $records;
    }

    /**
     * @param iterable<string>|null $ids identifiers known to be wards; null for all
     *
     * @return list<Ward>
     */
    public static function wards(?iterable $ids = null): array
    {
        $rows = Wards::ROWS;
        $districts = Districts::ROWS;
        $records = [];
        foreach ($ids ?? array_keys($rows) as $id) {
            $records[] = self::$wards[$id]
                ??= new Ward($id, $rows[$id][0], $rows[$id][2], $districts[$rows[$id][2]][2]);
        }

        return $records;
    }

    /**
     * @param iterable<string> $ids identifiers known to exist, of any level
     *
     * @return list<Location>
     */
    public static function locations(iterable $ids): array
    {
        $records = [];
        foreach ($ids as $id) {
            $record = self::location($id);
            if ($record !== null) {
                $records[] = $record;
            }
        }

        return $records;
    }

    /** @return list<District> the districts of a region, in name order */
    public static function districtsIn(string $regionId): array
    {
        if (!isset(Regions::ROWS[$regionId])) {
            return [];
        }
        $ids = [];
        foreach (Districts::ROWS as $id => $row) {
            if ($row[2] === $regionId) {
                $ids[] = $id;
            }
        }

        return self::districts($ids);
    }

    /** @return list<Ward> the wards of a district, in name order */
    public static function wardsInDistrict(string $districtId): array
    {
        if (!isset(Districts::ROWS[$districtId])) {
            return [];
        }
        $ids = [];
        foreach (Wards::ROWS as $id => $row) {
            if ($row[2] === $districtId) {
                $ids[] = $id;
            }
        }

        return self::wards($ids);
    }

    /** @return list<Ward> the wards of every district of a region, in name order */
    public static function wardsInRegion(string $regionId): array
    {
        if (!isset(Regions::ROWS[$regionId])) {
            return [];
        }
        $districts = Districts::ROWS;
        $ids = [];
        foreach (Wards::ROWS as $id => $row) {
            if ($districts[$row[2]][2] === $regionId) {
                $ids[] = $id;
            }
        }

        return self::wards($ids);
    }

    /**
     * Forget the record objects built so far. Results are unaffected; they are
     * built again when next asked for. Only useful to release memory in a
     * long-running process, and in tests.
     */
    public static function reset(): void
    {
        self::$regions = self::$districts = self::$wards = [];
    }
}
