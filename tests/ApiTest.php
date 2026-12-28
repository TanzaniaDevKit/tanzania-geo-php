<?php

declare(strict_types=1);

namespace TanzaniaDevKit\TanzaniaGeo\Tests;

use PHPUnit\Framework\TestCase;
use TanzaniaDevKit\TanzaniaGeo\DatasetInfo;
use TanzaniaDevKit\TanzaniaGeo\District;
use TanzaniaDevKit\TanzaniaGeo\Exception\AmbiguousNameException;
use TanzaniaDevKit\TanzaniaGeo\Exception\TanzaniaGeoException;
use TanzaniaDevKit\TanzaniaGeo\Internal\Store;
use TanzaniaDevKit\TanzaniaGeo\Location;
use TanzaniaDevKit\TanzaniaGeo\Region;
use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;
use TanzaniaDevKit\TanzaniaGeo\Ward;

/**
 * Behaviour specific to the PHP package. Behaviour shared by every SDK is in ContractTest.
 */
final class ApiTest extends TestCase
{
    private const SEARCH_OPTIONS = ['query: string', 'within: ?string = null', 'limit: ?int = null', 'fuzzy: bool = false'];

    public function testThePublicApiIsExactlyThis(): void
    {
        $expected = [
            'getAllLocations' => [],
            'getChildren' => ['id: string'],
            'getDatasetInfo' => [],
            'getDistrictById' => ['id: string'],
            'getDistrictByName' => ['name: string', 'within: ?string = null'],
            'getDistricts' => [],
            'getDistrictsByRegion' => ['regionId: string'],
            'getLocationById' => ['id: string'],
            'getLocationHierarchy' => ['id: string'],
            'getParent' => ['id: string'],
            'getRegionById' => ['id: string'],
            'getRegionByName' => ['name: string'],
            'getRegions' => [],
            'getWardById' => ['id: string'],
            'getWardByName' => ['name: string', 'within: ?string = null'],
            'getWards' => [],
            'getWardsByDistrict' => ['districtId: string'],
            'getWardsByRegion' => ['regionId: string'],
            'searchDistricts' => self::SEARCH_OPTIONS,
            'searchKey' => ['value: string'],
            'searchLocations' => self::SEARCH_OPTIONS,
            'searchRegions' => self::SEARCH_OPTIONS,
            'searchWards' => self::SEARCH_OPTIONS,
        ];

        $actual = [];
        foreach ((new \ReflectionClass(TanzaniaGeo::class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            self::assertTrue($method->isStatic(), $method->getName());
            $actual[$method->getName()] = array_map(
                static fn(\ReflectionParameter $parameter): string => $parameter->getName() . ': ' . $parameter->getType()
                    . ($parameter->isDefaultValueAvailable() ? ' = ' . strtolower(var_export($parameter->getDefaultValue(), true)) : ''),
                $method->getParameters(),
            );
        }
        ksort($actual);

        self::assertSame($expected, $actual);
    }

    public function testTheClassIsStaticOnly(): void
    {
        $class = new \ReflectionClass(TanzaniaGeo::class);

        self::assertTrue($class->isFinal());
        self::assertFalse($class->isInstantiable());
    }

    public function testRecordsAreImmutable(): void
    {
        $region = TanzaniaGeo::getRegionById('TZ-REG-ARUSHA');
        self::assertNotNull($region);

        try {
            // Through reflection, so that the attempt is made at run time
            // rather than rejected by static analysis.
            (new \ReflectionProperty($region, 'name'))->setValue($region, 'Changed');
            self::fail('a record was modified');
        } catch (\Error $error) {
            self::assertStringContainsString('readonly', $error->getMessage());
        }
        self::assertSame('Arusha', $region->name);
        self::assertTrue((new \ReflectionClass(Region::class))->isReadOnly());
        self::assertTrue((new \ReflectionClass(District::class))->isReadOnly());
        self::assertTrue((new \ReflectionClass(Ward::class))->isReadOnly());
        self::assertTrue((new \ReflectionClass(DatasetInfo::class))->isReadOnly());
    }

    public function testRecordsHaveTheDocumentedFields(): void
    {
        $region = TanzaniaGeo::getRegionById('TZ-REG-ARUSHA');
        $district = TanzaniaGeo::getDistrictById('TZ-DIS-ARUSHA-ARUMERU');
        $ward = TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI');

        self::assertSame(
            ['id' => 'TZ-REG-ARUSHA', 'name' => 'Arusha', 'level' => 'region', 'countryCode' => 'TZ', 'parentId' => null],
            get_object_vars($region ?? self::fail()),
        );
        self::assertSame(
            [
                'id' => 'TZ-DIS-ARUSHA-ARUMERU',
                'name' => 'Arumeru',
                'level' => 'district',
                'countryCode' => 'TZ',
                'parentId' => 'TZ-REG-ARUSHA',
                'regionId' => 'TZ-REG-ARUSHA',
            ],
            get_object_vars($district ?? self::fail()),
        );
        self::assertSame(
            [
                'id' => 'TZ-WRD-ARUSHA-ARUMERU-AKHERI',
                'name' => 'Akheri',
                'level' => 'ward',
                'countryCode' => 'TZ',
                'parentId' => 'TZ-DIS-ARUSHA-ARUMERU',
                'districtId' => 'TZ-DIS-ARUSHA-ARUMERU',
                'regionId' => 'TZ-REG-ARUSHA',
            ],
            get_object_vars($ward ?? self::fail()),
        );
    }

    public function testTheSameRecordIsTheSameObjectAndListsAreNewArrays(): void
    {
        self::assertSame(TanzaniaGeo::getRegionById('TZ-REG-ARUSHA'), TanzaniaGeo::getRegions()[0]);
        self::assertSame(TanzaniaGeo::getRegionById('TZ-REG-ARUSHA'), TanzaniaGeo::getLocationById('TZ-REG-ARUSHA'));
        self::assertSame(TanzaniaGeo::getRegionById('TZ-REG-ARUSHA'), TanzaniaGeo::searchLocations('Arusha')[0]);

        $regions = TanzaniaGeo::getRegions();
        array_pop($regions);
        self::assertCount(31, TanzaniaGeo::getRegions());
    }

    public function testEveryListIsAList(): void
    {
        $lists = [
            TanzaniaGeo::getRegions(),
            TanzaniaGeo::getDistrictsByRegion('TZ-REG-MWANZA'),
            TanzaniaGeo::getWardsByDistrict('TZ-DIS-ARUSHA-ARUMERU'),
            TanzaniaGeo::getWardsByRegion('TZ-REG-MWANZA'),
            TanzaniaGeo::getChildren('TZ-REG-MWANZA'),
            TanzaniaGeo::getLocationHierarchy('TZ-WRD-ARUSHA-ARUMERU-AKHERI') ?? self::fail(),
            TanzaniaGeo::searchLocations('ma', limit: 7),
            TanzaniaGeo::searchWards('ma', within: 'TZ-REG-TANGA', fuzzy: true),
        ];
        foreach ($lists as $list) {
            self::assertNotSame([], $list);
            // A list encodes as a JSON array; an array with gaps would encode as an object.
            self::assertTrue(array_is_list($list));
        }
    }

    public function testNotFoundIsNullOrAnEmptyArray(): void
    {
        self::assertNull(TanzaniaGeo::getRegionById('TZ-REG-NOWHERE'));
        self::assertNull(TanzaniaGeo::getRegionById(''));
        self::assertNull(TanzaniaGeo::getRegionById('tz-reg-arusha'));
        self::assertNull(TanzaniaGeo::getRegionById('TZ-DIS-ARUSHA-ARUMERU'));
        self::assertNull(TanzaniaGeo::getDistrictById('TZ-REG-ARUSHA'));
        self::assertNull(TanzaniaGeo::getWardById('TZ-REG-ARUSHA'));
        self::assertNull(TanzaniaGeo::getRegionByName('Atlantis'));
        self::assertNull(TanzaniaGeo::getParent('TZ-REG-ARUSHA'));
        self::assertNull(TanzaniaGeo::getParent('nope'));
        self::assertNull(TanzaniaGeo::getLocationHierarchy('nope'));
        self::assertSame([], TanzaniaGeo::getDistrictsByRegion(''));
        self::assertSame([], TanzaniaGeo::getDistrictsByRegion('TZ-DIS-ARUSHA-ARUMERU'));
        self::assertSame([], TanzaniaGeo::getWardsByDistrict('TZ-REG-ARUSHA'));
        self::assertSame([], TanzaniaGeo::getWardsByRegion('TZ-DIS-ARUSHA-ARUMERU'));
        self::assertSame([], TanzaniaGeo::getChildren('TZ-WRD-ARUSHA-ARUMERU-AKHERI'));
        self::assertSame([], TanzaniaGeo::searchLocations('zzzzzz'));
        self::assertSame([], TanzaniaGeo::searchLocations(''));
        self::assertSame([], TanzaniaGeo::searchRegions('Arusha', within: 'TZ-REG-ARUSHA'));
    }

    public function testIdentifiersThatLookLikeNumbersAreNotFound(): void
    {
        // PHP turns numeric string keys into integers; make sure that is harmless.
        foreach (['0', '1', '123', '-1', '1.5', ' 1'] as $id) {
            self::assertNull(TanzaniaGeo::getLocationById($id));
            self::assertSame([], TanzaniaGeo::getChildren($id));
            self::assertSame([], TanzaniaGeo::searchWards('ma', within: $id));
            self::assertNull(TanzaniaGeo::getWardByName('Majengo', within: $id));
        }
    }

    public function testOptionsCanBePassedByNameOrByPosition(): void
    {
        $byName = TanzaniaGeo::searchWards('ma', fuzzy: true, limit: 5, within: 'TZ-REG-TANGA');
        $byPosition = TanzaniaGeo::searchWards('ma', 'TZ-REG-TANGA', 5, true);

        self::assertCount(5, $byName);
        self::assertSame($byName, $byPosition);
        self::assertSame($byName, TanzaniaGeo::searchWards('ma', within: 'TZ-REG-TANGA', limit: 5, fuzzy: false));
        self::assertSame(
            TanzaniaGeo::getWardByName('Majengo', within: 'TZ-DIS-TANGA-TANGA'),
            TanzaniaGeo::getWardByName('Majengo', 'TZ-DIS-TANGA-TANGA'),
        );
    }

    public function testAnAmbiguousNameThrowsAndCarriesTheMatches(): void
    {
        try {
            TanzaniaGeo::getWardByName('majengo');
            self::fail('expected an AmbiguousNameException');
        } catch (AmbiguousNameException $exception) {
            self::assertInstanceOf(TanzaniaGeoException::class, $exception);
            self::assertInstanceOf(\RuntimeException::class, $exception);
            self::assertSame('majengo', $exception->query);
            self::assertCount(20, $exception->matches);
            self::assertContainsOnlyInstancesOf(Ward::class, $exception->matches);
            self::assertSame(
                '20 wards are named "majengo". Pass within: to choose one, or read $exception->matches.',
                $exception->getMessage(),
            );
        }
    }

    public function testAnInvalidLimitThrowsEvenForAnEmptyQuery(): void
    {
        foreach ([0, -1, PHP_INT_MIN] as $limit) {
            foreach (['ma', ''] as $query) {
                try {
                    TanzaniaGeo::searchLocations($query, limit: $limit);
                    self::fail("limit {$limit} was accepted");
                } catch (\InvalidArgumentException $exception) {
                    self::assertSame("limit must be 1 or more, got {$limit}", $exception->getMessage());
                }
            }
        }
        self::assertCount(1, TanzaniaGeo::searchLocations('ma', limit: 1));
        self::assertSame(TanzaniaGeo::searchRegions('a'), TanzaniaGeo::searchRegions('a', limit: PHP_INT_MAX));
    }

    public function testWrongTypesAreTypeErrorsUnderStrictTypes(): void
    {
        $calls = [
            static fn() => TanzaniaGeo::getRegionById(123),                  // @phpstan-ignore argument.type
            static fn() => TanzaniaGeo::getRegionById(null),                 // @phpstan-ignore argument.type
            static fn() => TanzaniaGeo::getWardByName('Majengo', 5),         // @phpstan-ignore argument.type
            static fn() => TanzaniaGeo::searchWards('ma', limit: 1.5),       // @phpstan-ignore argument.type
            static fn() => TanzaniaGeo::searchWards('ma', limit: '3'),       // @phpstan-ignore argument.type
            static fn() => TanzaniaGeo::searchWards('ma', fuzzy: 'yes'),     // @phpstan-ignore argument.type
            static fn() => TanzaniaGeo::searchKey(['Arusha']),               // @phpstan-ignore argument.type
        ];
        foreach ($calls as $index => $call) {
            try {
                $call();
                self::fail("call {$index} was accepted");
            } catch (\TypeError $error) {
                self::assertStringContainsString('must be of type', $error->getMessage());
            }
        }
    }

    public function testRecordsEncodeAsJsonWithCanonicalFieldNames(): void
    {
        self::assertSame(
            '{"id":"TZ-WRD-ARUSHA-ARUMERU-AKHERI","name":"Akheri","level":"ward","country_code":"TZ",'
            . '"parent_id":"TZ-DIS-ARUSHA-ARUMERU","district_id":"TZ-DIS-ARUSHA-ARUMERU","region_id":"TZ-REG-ARUSHA"}',
            json_encode(TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI'), JSON_THROW_ON_ERROR),
        );
        self::assertSame(
            '{"id":"TZ-REG-ARUSHA","name":"Arusha","level":"region","country_code":"TZ","parent_id":null}',
            json_encode(TanzaniaGeo::getRegionById('TZ-REG-ARUSHA'), JSON_THROW_ON_ERROR),
        );
        self::assertSame(
            '{"dataset_version":"0.1.0","schema_version":"1.0.0","contract_version":"1.0.0","country_code":"TZ",'
            . '"record_counts":{"regions":31,"districts":154,"wards":4080}}',
            json_encode(TanzaniaGeo::getDatasetInfo(), JSON_THROW_ON_ERROR),
        );
        self::assertStringStartsWith('[{"id":"TZ-DIS-', json_encode(TanzaniaGeo::getDistrictsByRegion('TZ-REG-ARUSHA'), JSON_THROW_ON_ERROR));
    }

    public function testRecordsSurviveSerializeAndCompareByValue(): void
    {
        foreach (['TZ-REG-ARUSHA', 'TZ-DIS-ARUSHA-ARUMERU', 'TZ-WRD-ARUSHA-ARUMERU-AKHERI'] as $id) {
            $record = TanzaniaGeo::getLocationById($id);
            $copy = unserialize(serialize($record));

            self::assertInstanceOf(Location::class, $copy);
            self::assertNotSame($record, $copy);
            self::assertEquals($record, $copy);
        }
    }

    public function testResettingTheStoreChangesNothingVisible(): void
    {
        $before = TanzaniaGeo::searchLocations('moro', fuzzy: true);
        $ward = TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI');
        Store::reset();

        self::assertEquals($before, TanzaniaGeo::searchLocations('moro', fuzzy: true));
        self::assertEquals($ward, TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI'));
        self::assertCount(4080, TanzaniaGeo::getWards());
    }

    public function testAWardCanBeLoadedBeforeAnythingElse(): void
    {
        // Each level loads on its own; a ward needs its district's region.
        Store::reset();
        self::assertSame('TZ-REG-ARUSHA', TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI')?->regionId);
        Store::reset();
        self::assertSame('Arusha', TanzaniaGeo::getLocationHierarchy('TZ-WRD-ARUSHA-ARUMERU-AKHERI')[0]->name ?? null);
        Store::reset();
        self::assertCount(53, TanzaniaGeo::getWardsByDistrict('TZ-DIS-ARUSHA-ARUMERU'));
    }

    public function testVersionsAreDeclaredConsistently(): void
    {
        $composer = Canonical::read('../composer.json');
        $lock = Canonical::read('lock.json');
        $info = TanzaniaGeo::getDatasetInfo();
        $changelog = (string) file_get_contents(Canonical::ROOT . '/CHANGELOG.md');
        $readme = (string) file_get_contents(Canonical::ROOT . '/README.md');

        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', TanzaniaGeo::VERSION);
        $extra = is_array($composer['extra'] ?? null) ? $composer['extra'] : [];
        self::assertSame(
            ['dataset-version' => $info->datasetVersion, 'contract-version' => $info->contractVersion],
            $extra['tanzania-geo'] ?? null,
        );
        self::assertSame($lock['datasetVersion'], $info->datasetVersion);
        self::assertSame($lock['schemaVersion'], $info->schemaVersion);
        self::assertSame($lock['contractVersion'], $info->contractVersion);
        // Composer takes the package version from the Git tag, so it is not in composer.json.
        self::assertArrayNotHasKey('version', $composer);
        self::assertStringContainsString('## [' . TanzaniaGeo::VERSION . ']', $changelog);
        self::assertStringContainsString(
            sprintf('| %s | %s | %s |', TanzaniaGeo::VERSION, $info->datasetVersion, $info->contractVersion),
            $readme,
        );
    }

    /**
     * The library must run on a PHP with no optional extensions: no mbstring,
     * intl or iconv. Checks every function called anywhere in src/.
     */
    public function testTheLibraryUsesOnlyFunctionsBuiltIntoEveryPhp(): void
    {
        $always = ['Core', 'standard', 'pcre', 'SPL'];
        $files = [];
        $tree = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(Canonical::ROOT . '/src', \FilesystemIterator::SKIP_DOTS));
        foreach ($tree as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        self::assertGreaterThanOrEqual(10, count($files));

        $called = [];
        foreach ($files as $file) {
            $tokens = \PhpToken::tokenize((string) file_get_contents($file));
            $tokens = array_values(array_filter($tokens, static fn(\PhpToken $token): bool => !$token->isIgnorable()));
            foreach ($tokens as $index => $token) {
                $isCall = $token->is([T_STRING, T_NAME_FULLY_QUALIFIED])
                    && ($tokens[$index + 1]->text ?? '') === '('
                    && !$tokens[max(0, $index - 1)]->is([T_FUNCTION, T_NEW, T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR]);
                $name = ltrim($token->text, '\\');
                if ($isCall && function_exists($name)) {
                    $called[$name] = (new \ReflectionFunction($name))->getExtensionName();
                }
            }
        }

        self::assertArrayHasKey('strtr', $called);
        self::assertArrayHasKey('preg_replace', $called);
        self::assertSame([], array_diff($called, $always), 'functions from optional extensions');
    }
}
