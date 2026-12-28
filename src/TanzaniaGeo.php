<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo;

use TanzaniaDevKit\TanzaniaGeo\Exception\AmbiguousNameException;
use TanzaniaDevKit\TanzaniaGeo\Internal\Data\Meta;
use TanzaniaDevKit\TanzaniaGeo\Internal\Matcher;
use TanzaniaDevKit\TanzaniaGeo\Internal\Normalizer;
use TanzaniaDevKit\TanzaniaGeo\Internal\Store;

/**
 * Tanzania's regions, districts and wards. Offline: no database, no network.
 *
 *     $regions   = TanzaniaGeo::getRegions();
 *     $districts = TanzaniaGeo::getDistrictsByRegion('TZ-REG-ARUSHA');
 *     $wards     = TanzaniaGeo::getWardsByDistrict('TZ-DIS-ARUSHA-ARUMERU');
 *
 * Every list is in name order (ignoring case and apostrophes) unless stated
 * otherwise. A record that does not exist is not an error: lookups return null
 * and listings return an empty array.
 *
 * The search methods accept the same options, best passed by name:
 *
 *  - `within`: only records inside this region or district (its identifier).
 *    An unknown identifier matches nothing.
 *  - `limit`: return at most this many; 1 or more.
 *  - `fuzzy`: also return near-misses, so `morogro` finds Morogoro.
 */
final class TanzaniaGeo
{
    /** Version of this package. */
    public const VERSION = '0.1.0';

    private function __construct() {}

    // --- regions ---------------------------------------------------------------------

    /**
     * All regions, in name order.
     *
     * @return list<Region>
     */
    public static function getRegions(): array
    {
        return Store::regions();
    }

    /**
     * The region with this identifier, or null.
     */
    public static function getRegionById(string $id): ?Region
    {
        return Store::region($id);
    }

    /**
     * The region with this name, ignoring case, accents and apostrophes; or null.
     */
    public static function getRegionByName(string $name): ?Region
    {
        $id = Matcher::findByName(Matcher::REGION, $name, null);

        return $id === null ? null : Store::region($id);
    }

    /**
     * Regions matching the query, best match first.
     *
     * @return list<Region>
     *
     * @throws \InvalidArgumentException if `$limit` is less than 1
     */
    public static function searchRegions(string $query, ?string $within = null, ?int $limit = null, bool $fuzzy = false): array
    {
        return Store::regions(Matcher::search([Matcher::REGION], $query, $within, $limit, $fuzzy));
    }

    // --- districts -------------------------------------------------------------------

    /**
     * All districts, in name order.
     *
     * @return list<District>
     */
    public static function getDistricts(): array
    {
        return Store::districts();
    }

    /**
     * The district with this identifier, or null.
     */
    public static function getDistrictById(string $id): ?District
    {
        return Store::district($id);
    }

    /**
     * The district with this name, ignoring case, accents and apostrophes; or null.
     *
     * @param string|null $within only consider districts of this region (its identifier)
     *
     * @throws AmbiguousNameException if several districts share the name
     */
    public static function getDistrictByName(string $name, ?string $within = null): ?District
    {
        $id = Matcher::findByName(Matcher::DISTRICT, $name, $within);

        return $id === null ? null : Store::district($id);
    }

    /**
     * The districts of a region, in name order. Empty if the region is unknown.
     *
     * @return list<District>
     */
    public static function getDistrictsByRegion(string $regionId): array
    {
        return Store::districtsIn($regionId);
    }

    /**
     * Districts matching the query, best match first.
     *
     * @return list<District>
     *
     * @throws \InvalidArgumentException if `$limit` is less than 1
     */
    public static function searchDistricts(string $query, ?string $within = null, ?int $limit = null, bool $fuzzy = false): array
    {
        return Store::districts(Matcher::search([Matcher::DISTRICT], $query, $within, $limit, $fuzzy));
    }

    // --- wards -----------------------------------------------------------------------

    /**
     * All wards, in name order.
     *
     * @return list<Ward>
     */
    public static function getWards(): array
    {
        return Store::wards();
    }

    /**
     * The ward with this identifier, or null.
     */
    public static function getWardById(string $id): ?Ward
    {
        return Store::ward($id);
    }

    /**
     * The ward with this name, ignoring case, accents and apostrophes; or null.
     *
     * Many ward names are shared between districts, so pass `within` with a
     * district or region identifier.
     *
     * @param string|null $within only consider wards inside this district or region (its identifier)
     *
     * @throws AmbiguousNameException if several wards share the name
     */
    public static function getWardByName(string $name, ?string $within = null): ?Ward
    {
        $id = Matcher::findByName(Matcher::WARD, $name, $within);

        return $id === null ? null : Store::ward($id);
    }

    /**
     * The wards of a district, in name order. Empty if the district is unknown.
     *
     * @return list<Ward>
     */
    public static function getWardsByDistrict(string $districtId): array
    {
        return Store::wardsInDistrict($districtId);
    }

    /**
     * The wards of every district of a region, in name order. Empty if the region is unknown.
     *
     * @return list<Ward>
     */
    public static function getWardsByRegion(string $regionId): array
    {
        return Store::wardsInRegion($regionId);
    }

    /**
     * Wards matching the query, best match first.
     *
     * @return list<Ward>
     *
     * @throws \InvalidArgumentException if `$limit` is less than 1
     */
    public static function searchWards(string $query, ?string $within = null, ?int $limit = null, bool $fuzzy = false): array
    {
        return Store::wards(Matcher::search([Matcher::WARD], $query, $within, $limit, $fuzzy));
    }

    // --- any level -------------------------------------------------------------------

    /**
     * Every record: regions, then districts, then wards, each in name order.
     *
     * @return list<Location>
     */
    public static function getAllLocations(): array
    {
        return [...Store::regions(), ...Store::districts(), ...Store::wards()];
    }

    /**
     * The record of any level with this identifier, or null.
     */
    public static function getLocationById(string $id): ?Location
    {
        return Store::location($id);
    }

    /**
     * The record one level up. Null for a region or an unknown identifier.
     */
    public static function getParent(string $id): ?Location
    {
        $parentId = Store::location($id)?->parentId;

        return $parentId === null ? null : Store::location($parentId);
    }

    /**
     * The records directly below this one, in name order: the districts of a
     * region, or the wards of a district. Empty for a ward or an unknown identifier.
     *
     * @return list<District>|list<Ward>
     */
    public static function getChildren(string $id): array
    {
        return Store::districtsIn($id) ?: Store::wardsInDistrict($id);
    }

    /**
     * The path from the region down to this record, top first. The record
     * itself is last. Null for an unknown identifier.
     *
     * @return list<Location>|null
     */
    public static function getLocationHierarchy(string $id): ?array
    {
        $record = Store::location($id);
        if ($record === null) {
            return null;
        }
        $path = [$record];
        while ($record !== null && $record->parentId !== null) {
            $record = Store::location($record->parentId);
            if ($record !== null) {
                array_unshift($path, $record);
            }
        }

        return $path;
    }

    /**
     * Records of every level matching the query, best match first.
     *
     * @return list<Location>
     *
     * @throws \InvalidArgumentException if `$limit` is less than 1
     */
    public static function searchLocations(string $query, ?string $within = null, ?int $limit = null, bool $fuzzy = false): array
    {
        $levels = [Matcher::REGION, Matcher::DISTRICT, Matcher::WARD];

        return Store::locations(Matcher::search($levels, $query, $within, $limit, $fuzzy));
    }

    // --- other -----------------------------------------------------------------------

    /**
     * The versions and record counts of the dataset embedded in this package.
     */
    public static function getDatasetInfo(): DatasetInfo
    {
        return new DatasetInfo(
            Meta::DATASET_VERSION,
            Meta::SCHEMA_VERSION,
            Meta::CONTRACT_VERSION,
            'TZ',
            ['regions' => Meta::REGIONS, 'districts' => Meta::DISTRICTS, 'wards' => Meta::WARDS],
        );
    }

    /**
     * The normalised form used to match and sort names: case-insensitive,
     * accent-insensitive and apostrophe-insensitive.
     *
     *     TanzaniaGeo::searchKey("NG’APA") === TanzaniaGeo::searchKey('ngapa');  // true
     *     TanzaniaGeo::searchKey('Dar-es-Salaam');                               // 'dar es salaam'
     *
     * The result is identical in every TanzaniaGeo SDK.
     */
    public static function searchKey(string $value): string
    {
        return Normalizer::searchKey($value);
    }
}
