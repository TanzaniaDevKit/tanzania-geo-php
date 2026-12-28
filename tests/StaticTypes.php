<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Tests;

use TanzaniaDevKit\TanzaniaGeo\DatasetInfo;
use TanzaniaDevKit\TanzaniaGeo\District;
use TanzaniaDevKit\TanzaniaGeo\Exception\AmbiguousNameException;
use TanzaniaDevKit\TanzaniaGeo\Location;
use TanzaniaDevKit\TanzaniaGeo\Region;
use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;
use TanzaniaDevKit\TanzaniaGeo\Ward;

/**
 * Checked by PHPStan, never run: the types a user of the package sees.
 *
 * Lines without a comment must be accepted. Each line carrying an ignore
 * comment must be rejected with exactly the error it names; PHPStan reports an ignore that
 * matches nothing, so a declared type that became too loose fails the analysis.
 */
final class StaticTypes
{
    public static function returnTypes(): void
    {
        self::regions(TanzaniaGeo::getRegions());
        self::regions(TanzaniaGeo::searchRegions('aru', limit: 3, fuzzy: true));
        self::districts(TanzaniaGeo::getDistricts());
        self::districts(TanzaniaGeo::getDistrictsByRegion('TZ-REG-ARUSHA'));
        self::districts(TanzaniaGeo::searchDistricts('aru', within: 'TZ-REG-ARUSHA'));
        self::wards(TanzaniaGeo::getWards());
        self::wards(TanzaniaGeo::getWardsByDistrict('TZ-DIS-ARUSHA-ARUMERU'));
        self::wards(TanzaniaGeo::getWardsByRegion('TZ-REG-ARUSHA'));
        self::wards(TanzaniaGeo::searchWards('akh'));
        self::locations(TanzaniaGeo::getAllLocations());
        self::locations(TanzaniaGeo::searchLocations('aru'));
        self::locations(TanzaniaGeo::getChildren('TZ-REG-ARUSHA'));
        self::locations(TanzaniaGeo::getLocationHierarchy('TZ-REG-ARUSHA') ?? []);
        self::locations(TanzaniaGeo::getRegions());  // a list of regions is a list of locations

        self::nullableRegion(TanzaniaGeo::getRegionById('TZ-REG-ARUSHA'));
        self::nullableRegion(TanzaniaGeo::getRegionByName('Arusha'));
        self::nullableDistrict(TanzaniaGeo::getDistrictById('TZ-DIS-ARUSHA-ARUMERU'));
        self::nullableDistrict(TanzaniaGeo::getDistrictByName('Arumeru', within: 'TZ-REG-ARUSHA'));
        self::nullableWard(TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI'));
        self::nullableWard(TanzaniaGeo::getWardByName('Akheri', within: 'TZ-DIS-ARUSHA-ARUMERU'));
        self::nullableLocation(TanzaniaGeo::getLocationById('TZ-REG-ARUSHA'));
        self::nullableLocation(TanzaniaGeo::getParent('TZ-DIS-ARUSHA-ARUMERU'));

        self::string(TanzaniaGeo::searchKey('Arusha'));
        self::string(TanzaniaGeo::VERSION);
        self::info(TanzaniaGeo::getDatasetInfo());
        self::int(TanzaniaGeo::getDatasetInfo()->recordCounts['wards']);
    }

    public static function fields(Region $region, District $district, Ward $ward, Location $location): void
    {
        self::string($region->id);
        self::string($region->name);
        self::string($region->level);
        self::string($region->countryCode);
        self::string($district->regionId);
        self::string($ward->districtId);
        self::string($ward->regionId);
        self::string($location->id);
        self::string(json_encode($ward, JSON_THROW_ON_ERROR));
        self::string($ward->toArray()['district_id']);
        self::string($district->toArray()['parent_id']);

        if ($location instanceof Ward) {
            self::string($location->districtId);
        }
    }

    /** @param list<Location> $matches */
    public static function exception(AmbiguousNameException $exception, array $matches): void
    {
        self::string($exception->query);
        self::locations($exception->matches);
        self::string($exception->getMessage());
    }

    public static function rejected(Region $region, Location $location): void
    {
        self::wards(TanzaniaGeo::getRegions());                                // @phpstan-ignore argument.type
        self::regions(TanzaniaGeo::getAllLocations());                         // @phpstan-ignore argument.type
        self::wards(TanzaniaGeo::searchLocations('a'));                        // @phpstan-ignore argument.type
        self::wards(TanzaniaGeo::getChildren('TZ-REG-ARUSHA'));                // @phpstan-ignore argument.type
        self::locations(TanzaniaGeo::getLocationHierarchy('TZ-REG-ARUSHA'));   // @phpstan-ignore argument.type
        self::region(TanzaniaGeo::getRegionById('TZ-REG-ARUSHA'));             // @phpstan-ignore argument.type
        self::region(TanzaniaGeo::getLocationById('TZ-REG-ARUSHA'));           // @phpstan-ignore argument.type
        self::nullableWard(TanzaniaGeo::getDistrictById('x'));                 // @phpstan-ignore argument.type
        self::string($region->parentId);                                       // @phpstan-ignore argument.type
        self::string($location->parentId);                                     // @phpstan-ignore argument.type
        self::string($location->regionId);                                     // @phpstan-ignore property.notFound, argument.type
        self::string($region->toArray()['parent_id']);                         // @phpstan-ignore argument.type
        self::string($region->toArray()['region_id']);                         // @phpstan-ignore offsetAccess.notFound, argument.type

        $region->name = 'Changed';                                             // @phpstan-ignore property.readOnlyAssignOutOfClass
        new TanzaniaGeo();                                                     // @phpstan-ignore new.privateConstructor, new.resultUnused
        TanzaniaGeo::getRegionById(1);                                         // @phpstan-ignore argument.type
        TanzaniaGeo::getRegionByName('Arusha', within: 'x');                   // @phpstan-ignore argument.unknown
        TanzaniaGeo::searchWards('a', limit: '3');                             // @phpstan-ignore argument.type
        TanzaniaGeo::searchWards('a', limit: 1.5);                             // @phpstan-ignore argument.type
        TanzaniaGeo::searchWards('a', fuzzy: 1);                               // @phpstan-ignore argument.type
        TanzaniaGeo::searchWards('a', nearby: true);                           // @phpstan-ignore argument.unknown
        TanzaniaGeo::getWardsByDistrict();                                     // @phpstan-ignore arguments.count
    }

    /** @param list<Region> $value */
    private static function regions(array $value): void {}

    /** @param list<District> $value */
    private static function districts(array $value): void {}

    /** @param list<Ward> $value */
    private static function wards(array $value): void {}

    /** @param list<Location> $value */
    private static function locations(array $value): void {}

    private static function region(Region $value): void {}

    private static function nullableRegion(?Region $value): void {}

    private static function nullableDistrict(?District $value): void {}

    private static function nullableWard(?Ward $value): void {}

    private static function nullableLocation(?Location $value): void {}

    private static function info(DatasetInfo $value): void {}

    private static function string(string $value): void {}

    private static function int(int $value): void {}
}
