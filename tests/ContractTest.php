<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TanzaniaDevKit\TanzaniaGeo\DatasetInfo;
use TanzaniaDevKit\TanzaniaGeo\Exception\AmbiguousNameException;
use TanzaniaDevKit\TanzaniaGeo\Location;
use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;

/**
 * Runs the shared cross-SDK fixtures. Every TanzaniaGeo SDK must pass the same file.
 *
 * @phpstan-type ContractCase array{op: string, args: array<string, mixed>, expect: array<string, mixed>}
 */
final class ContractTest extends TestCase
{
    /** Contract operation => method of this package. */
    private const OPERATIONS = [
        'get_regions' => 'getRegions',
        'get_districts' => 'getDistricts',
        'get_wards' => 'getWards',
        'get_all_locations' => 'getAllLocations',
        'get_region_by_id' => 'getRegionById',
        'get_district_by_id' => 'getDistrictById',
        'get_ward_by_id' => 'getWardById',
        'get_location_by_id' => 'getLocationById',
        'get_region_by_name' => 'getRegionByName',
        'get_district_by_name' => 'getDistrictByName',
        'get_ward_by_name' => 'getWardByName',
        'get_districts_by_region' => 'getDistrictsByRegion',
        'get_wards_by_district' => 'getWardsByDistrict',
        'get_wards_by_region' => 'getWardsByRegion',
        'get_parent' => 'getParent',
        'get_children' => 'getChildren',
        'get_location_hierarchy' => 'getLocationHierarchy',
        'search_regions' => 'searchRegions',
        'search_districts' => 'searchDistricts',
        'search_wards' => 'searchWards',
        'search_locations' => 'searchLocations',
        'search_key' => 'searchKey',
        'get_dataset_info' => 'getDatasetInfo',
    ];

    /** Contract argument => parameter name of this package. */
    private const ARGUMENTS = [
        'id' => 'id',
        'name' => 'name',
        'query' => 'query',
        'value' => 'value',
        'region_id' => 'regionId',
        'district_id' => 'districtId',
        'within' => 'within',
        'limit' => 'limit',
        'fuzzy' => 'fuzzy',
    ];

    /** @return list<ContractCase> */
    private static function cases(): array
    {
        /** @var list<ContractCase> $cases */
        $cases = Canonical::read('contract.json')['cases'];

        return $cases;
    }

    /** @return iterable<string, array{ContractCase}> */
    public static function contractCases(): iterable
    {
        foreach (self::cases() as $index => $case) {
            yield sprintf('#%d %s %s', $index, $case['op'], json_encode($case['args'], JSON_THROW_ON_ERROR)) => [$case];
        }
    }

    public function testFixturesAreForThisPackage(): void
    {
        $contract = Canonical::read('contract.json');
        $info = TanzaniaGeo::getDatasetInfo();

        self::assertSame($contract['contract_version'], $info->contractVersion);
        self::assertSame($contract['dataset_version'], $info->datasetVersion);
        self::assertSame(433, $contract['case_count']);
        self::assertCount(433, self::cases());
    }

    public function testEveryContractOperationIsImplementedAndNothingElseIsAssumed(): void
    {
        $used = array_values(array_unique(array_column(self::cases(), 'op')));
        sort($used);
        $known = array_keys(self::OPERATIONS);
        sort($known);

        self::assertSame($known, $used);
        foreach (self::OPERATIONS as $method) {
            self::assertTrue(method_exists(TanzaniaGeo::class, $method), $method);
        }
    }

    /** @param ContractCase $case */
    #[DataProvider('contractCases')]
    public function testContract(array $case): void
    {
        self::assertSame($case['expect'], self::observe($case));
    }

    /**
     * Reduce a result to the form the fixtures record.
     *
     * @param ContractCase $case
     *
     * @return array<string, mixed>
     */
    private static function observe(array $case): array
    {
        $arguments = [];
        foreach ($case['args'] as $name => $value) {
            $arguments[self::parameterFor($name)] = $value;
        }

        $method = [TanzaniaGeo::class, self::methodFor($case['op'])];
        self::assertIsCallable($method);

        try {
            // Called from here, not through call_user_func or reflection, so
            // that this file's strict_types applies to the arguments.
            $result = $method(...$arguments);
        } catch (AmbiguousNameException $exception) {
            return ['error' => 'ambiguous_name', 'ids' => self::ids($exception->matches)];
        } catch (\InvalidArgumentException|\TypeError) {
            return ['error' => 'invalid_argument'];
        }

        if (array_key_exists('value', $case['expect'])) {
            if ($result instanceof DatasetInfo) {
                $result = $result->toArray();
                unset($result['contract_version']);  // not part of contract 1.0.0's get_dataset_info
            }

            return ['value' => $result];
        }
        if (array_key_exists('id', $case['expect'])) {
            self::assertTrue($result === null || $result instanceof Location);

            return ['id' => $result?->id];
        }
        self::assertTrue($result === null || is_array($result));

        return ['ids' => $result === null ? null : self::ids($result)];
    }

    private static function parameterFor(string $argument): string
    {
        return self::ARGUMENTS[$argument] ?? self::fail("no parameter for {$argument}");
    }

    private static function methodFor(string $operation): string
    {
        return self::OPERATIONS[$operation] ?? self::fail("no method for {$operation}");
    }

    /**
     * @param array<array-key, mixed> $records
     *
     * @return list<string>
     */
    private static function ids(array $records): array
    {
        self::assertTrue(array_is_list($records));
        $ids = [];
        foreach ($records as $record) {
            self::assertInstanceOf(Location::class, $record);
            $ids[] = $record->id;
        }

        return $ids;
    }
}
