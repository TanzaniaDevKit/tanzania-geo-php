<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Tests;

use PHPUnit\Framework\TestCase;
use TanzaniaDevKit\TanzaniaGeo\District;
use TanzaniaDevKit\TanzaniaGeo\Internal\Data\Districts;
use TanzaniaDevKit\TanzaniaGeo\Internal\Data\Regions;
use TanzaniaDevKit\TanzaniaGeo\Internal\Data\Wards;
use TanzaniaDevKit\TanzaniaGeo\Location;
use TanzaniaDevKit\TanzaniaGeo\Region;
use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;
use TanzaniaDevKit\TanzaniaGeo\Ward;

/**
 * The embedded data is the canonical dataset, field for field.
 *
 * The contract fixtures compare identifiers only; these tests compare whole records.
 */
final class DataTest extends TestCase
{
    public function testEveryCanonicalRecordIsReturnedUnchanged(): void
    {
        foreach (Canonical::all() as $expected) {
            $record = TanzaniaGeo::getLocationById((string) $expected['id']);
            self::assertNotNull($record, (string) $expected['id']);
            // assertSame on arrays also compares key order: the canonical field order.
            self::assertSame($expected, $record->toArray());
        }
    }

    public function testNothingIsAddedOrMissing(): void
    {
        self::assertSame(self::sortedIds(Canonical::records('regions')), self::sortedIds(TanzaniaGeo::getRegions()));
        self::assertSame(self::sortedIds(Canonical::records('districts')), self::sortedIds(TanzaniaGeo::getDistricts()));
        self::assertSame(self::sortedIds(Canonical::records('wards')), self::sortedIds(TanzaniaGeo::getWards()));
        self::assertSame(self::sortedIds(Canonical::all()), self::sortedIds(TanzaniaGeo::getAllLocations()));
    }

    public function testCountsMatchTheDatasetMetadata(): void
    {
        $dataset = Canonical::read('dataset.json');
        $info = TanzaniaGeo::getDatasetInfo();

        self::assertSame($dataset['dataset_version'], $info->datasetVersion);
        self::assertSame($dataset['schema_version'], $info->schemaVersion);
        self::assertSame('TZ', $info->countryCode);
        self::assertSame(
            ['regions' => 31, 'districts' => 154, 'wards' => 4080],
            $info->recordCounts,
        );
        self::assertCount($info->recordCounts['regions'], TanzaniaGeo::getRegions());
        self::assertCount($info->recordCounts['districts'], TanzaniaGeo::getDistricts());
        self::assertCount($info->recordCounts['wards'], TanzaniaGeo::getWards());
        self::assertCount(31 + 154 + 4080, TanzaniaGeo::getAllLocations());
    }

    public function testEachLevelHasItsOwnClass(): void
    {
        self::assertContainsOnlyInstancesOf(Region::class, TanzaniaGeo::getRegions());
        self::assertContainsOnlyInstancesOf(District::class, TanzaniaGeo::getDistricts());
        self::assertContainsOnlyInstancesOf(Ward::class, TanzaniaGeo::getWards());
    }

    public function testListsAreInNameOrderComputedIndependently(): void
    {
        foreach ([TanzaniaGeo::getRegions(), TanzaniaGeo::getDistricts(), TanzaniaGeo::getWards()] as $records) {
            $expected = $records;
            usort($expected, static fn(Location $a, Location $b): int => [TanzaniaGeo::searchKey($a->name), $a->id]
                <=> [TanzaniaGeo::searchKey($b->name), $b->id]);
            self::assertSame(self::ids($expected), self::ids($records));
        }
    }

    public function testListsByParentAgreeWithTheCanonicalParentFields(): void
    {
        $districtsOf = $wardsOfDistrict = $wardsOfRegion = [];
        foreach (Canonical::records('districts') as $district) {
            $districtsOf[$district['region_id']][] = $district['id'];
        }
        foreach (Canonical::records('wards') as $ward) {
            $wardsOfDistrict[$ward['district_id']][] = $ward['id'];
            $wardsOfRegion[$ward['region_id']][] = $ward['id'];
        }

        foreach (TanzaniaGeo::getRegions() as $region) {
            self::assertEqualsCanonicalizing($districtsOf[$region->id] ?? [], self::ids(TanzaniaGeo::getDistrictsByRegion($region->id)));
            self::assertEqualsCanonicalizing($wardsOfRegion[$region->id] ?? [], self::ids(TanzaniaGeo::getWardsByRegion($region->id)));
            self::assertSame(self::ids(TanzaniaGeo::getDistrictsByRegion($region->id)), self::ids(TanzaniaGeo::getChildren($region->id)));
        }
        foreach (TanzaniaGeo::getDistricts() as $district) {
            self::assertEqualsCanonicalizing($wardsOfDistrict[$district->id] ?? [], self::ids(TanzaniaGeo::getWardsByDistrict($district->id)));
            self::assertSame(self::ids(TanzaniaGeo::getWardsByDistrict($district->id)), self::ids(TanzaniaGeo::getChildren($district->id)));
        }
    }

    public function testEveryRecordLinksUpToARegion(): void
    {
        foreach (TanzaniaGeo::getWards() as $ward) {
            $district = TanzaniaGeo::getDistrictById($ward->districtId);
            self::assertNotNull($district);
            self::assertSame($district->regionId, $ward->regionId);
            self::assertSame($ward->districtId, $ward->parentId);
        }
        foreach (TanzaniaGeo::getDistricts() as $district) {
            self::assertNotNull(TanzaniaGeo::getRegionById($district->regionId));
            self::assertSame($district->regionId, $district->parentId);
        }
        foreach (TanzaniaGeo::getRegions() as $region) {
            self::assertNull($region->parentId);
        }
    }

    public function testStoredSearchKeysAreTheSearchKeysOfTheNames(): void
    {
        foreach ([Regions::ROWS, Districts::ROWS, Wards::ROWS] as $rows) {
            foreach ($rows as $id => $row) {
                self::assertSame(TanzaniaGeo::searchKey($row[0]), $row[1], $id);
            }
        }
    }

    public function testJsonOutputIsTheCanonicalJson(): void
    {
        $canonical = Canonical::records('wards');
        usort($canonical, static fn(array $a, array $b): int => [TanzaniaGeo::searchKey((string) $a['name']), $a['id']]
            <=> [TanzaniaGeo::searchKey((string) $b['name']), $b['id']]);

        self::assertSame(
            json_encode($canonical, JSON_THROW_ON_ERROR),
            json_encode(TanzaniaGeo::getWards(), JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @param array<array-key, Location> $records
     *
     * @return list<string>
     */
    private static function ids(array $records): array
    {
        return array_values(array_map(static fn(Location $record): string => $record->id, $records));
    }

    /**
     * @param array<array-key, Location|array<string, string|null>> $records
     *
     * @return list<string>
     */
    private static function sortedIds(array $records): array
    {
        $ids = [];
        foreach ($records as $record) {
            $ids[] = $record instanceof Location ? $record->id : (string) $record['id'];
        }
        sort($ids, SORT_STRING);

        return $ids;
    }
}
