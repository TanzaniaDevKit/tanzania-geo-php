# tanzania-geo for PHP

**Geographical data made simple.** Tanzania's regions, districts and wards as an
offline lookup library for PHP.

Part of [**TanzaniaGeo**](https://github.com/TanzaniaDevKit), a free,
community-driven developer project that provides consistent, developer-friendly
geographical data for Tanzania. Created by Fikiri SM.

**Documentation:** <https://tanzaniadevkit.github.io/tanzania-geo-docs/sdk/php> ·
[Data explorer](https://tanzaniadevkit.github.io/tanzania-geo-docs/explorer)

- 31 regions, 154 districts, 4,080 wards, embedded in the package
- No database, no network, no dependencies, no PHP extensions
- Immutable, typed records; checked with PHPStan at its maximum level
- PHP 8.2 and later; works in any framework or none

> **Status: 0.1.0 draft — not published to Packagist.** Until the first release,
> install it from GitHub; see [Install](#install).
>
> This package provides **offline lookup**. It is not government verification or
> an official register of administrative areas; see
> [About the data](#about-the-data).

## Install

`tanzaniadevkit/tanzania-geo` is not on Packagist yet. Until its first release,
install it from GitHub. Tell Composer where the repository is, in your
application's `composer.json`:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/TanzaniaDevKit/tanzania-geo-php" }
]
```

```bash
composer require tanzaniadevkit/tanzania-geo:dev-main
```

`dev-main` is the current `main` branch, because no release has been tagged.
After the first release the `repositories` entry is not needed and the command
will be:

```bash
composer require tanzaniadevkit/tanzania-geo
```

Using Laravel? This package works there as it is, and
[`tanzaniadevkit/laravel-geo`](https://github.com/TanzaniaDevKit/tanzania-geo-laravel) adds a facade, a
container service and a validation rule on top of it.

## Quick start

```php
use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;

$regions = TanzaniaGeo::getRegions();
// [Region(id: 'TZ-REG-ARUSHA', name: 'Arusha', ...), ...]

$districts = TanzaniaGeo::getDistrictsByRegion('TZ-REG-ARUSHA');
// Arumeru, Arusha, Karatu, Longido, Monduli, Ngorongoro

$wards = TanzaniaGeo::getWardsByDistrict('TZ-DIS-ARUSHA-ARUMERU');
// 53 wards, in name order

$results = TanzaniaGeo::searchLocations('Morogoro');
// the region Morogoro, then the district Morogoro

foreach ($regions as $region) {
    echo $region->id, ' ', $region->name, "\n";
}
```

## Three rules

1. **Store `id`, not `name`.** Names can be corrected in a later release;
   identifiers do not change.
2. **Never parse an `id`.** It is opaque, and it is not a government code. Use
   `regionId`, `districtId` and `parentId`.
3. **Never identify a ward by name alone.** 244 ward names occur in more than
   one district; `Majengo` occurs in 20. A lookup by name finds 246 ambiguous,
   because it ignores apostrophes: `Kimanga` and `Kimang'a`, and `Ngapa` and
   `Ng'apa`, are different wards that it cannot tell apart.

## Records

All in the namespace `TanzaniaDevKit\TanzaniaGeo`.

| Class | Properties |
|---|---|
| `Region` | `id`, `name`, `level` (`'region'`), `countryCode` (`'TZ'`), `parentId` (`null`) |
| `District` | `id`, `name`, `level` (`'district'`), `countryCode`, `parentId`, `regionId` |
| `Ward` | `id`, `name`, `level` (`'ward'`), `countryCode`, `parentId`, `districtId`, `regionId` |

All three extend `Location`, so `Location` is the type for "a record of any
level". Tell them apart with `instanceof`, or read `level`.

Records are `readonly`: assigning to a property throws. Within one PHP process
the same record is always the same object, so `===` works; records also compare
by value with `==` and survive `serialize()`. Every list is a new array you may
sort or filter freely.

### JSON and arrays

`toArray()` and `json_encode()` use the field names of the canonical dataset,
which are the same in every TanzaniaGeo SDK:

```php
json_encode(TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI'));
// {"id":"TZ-WRD-ARUSHA-ARUMERU-AKHERI","name":"Akheri","level":"ward","country_code":"TZ",
//  "parent_id":"TZ-DIS-ARUSHA-ARUMERU","district_id":"TZ-DIS-ARUSHA-ARUMERU","region_id":"TZ-REG-ARUSHA"}

json_encode(TanzaniaGeo::getDistrictsByRegion('TZ-REG-ARUSHA'));   // a JSON array of objects
```

## API

Every method is static on `TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo`.

### Regions

| Method | Returns |
|---|---|
| `getRegions()` | `list<Region>` |
| `getRegionById($id)` | `?Region` |
| `getRegionByName($name)` | `?Region` |
| `searchRegions($query, ...options)` | `list<Region>` |

### Districts

| Method | Returns |
|---|---|
| `getDistricts()` | `list<District>` |
| `getDistrictById($id)` | `?District` |
| `getDistrictByName($name, within: null)` | `?District` |
| `getDistrictsByRegion($regionId)` | `list<District>` |
| `searchDistricts($query, ...options)` | `list<District>` |

### Wards

| Method | Returns |
|---|---|
| `getWards()` | `list<Ward>` |
| `getWardById($id)` | `?Ward` |
| `getWardByName($name, within: null)` | `?Ward` |
| `getWardsByDistrict($districtId)` | `list<Ward>` |
| `getWardsByRegion($regionId)` | `list<Ward>` |
| `searchWards($query, ...options)` | `list<Ward>` |

### Any level

| Method | Returns |
|---|---|
| `getAllLocations()` | `list<Location>` — regions, then districts, then wards |
| `getLocationById($id)` | `?Location` |
| `getLocationHierarchy($id)` | `?list<Location>` — region first, the record itself last |
| `getChildren($id)` | `list<District>` or `list<Ward>` |
| `getParent($id)` | `?Location` |
| `searchLocations($query, ...options)` | `list<Location>` |

### Other

| Name | Is |
|---|---|
| `getDatasetInfo()` | `DatasetInfo`: dataset, schema and contract versions; record counts |
| `searchKey($text)` | The normalised form used for matching |
| `TanzaniaGeo::VERSION` | The package version |

Every method has a docblock, so your editor shows the same documentation.

The other TanzaniaGeo SDKs offer the same operations under their own language's
naming: `getWardsByDistrict` here is `get_wards_by_district` in Python.

## Behaviour

### Not found

A missing record is not an error.

| Call | Result when nothing matches |
|---|---|
| `get…ById`, `get…ByName`, `getParent`, `getLocationHierarchy` | `null` |
| Everything that returns a list | `[]` |

Identifiers are case-sensitive and matched exactly. A level-specific lookup
given another level's identifier returns `null`
(`TanzaniaGeo::getRegionById('TZ-DIS-ARUSHA-ARUMERU')`).

### Order

Lists are in name order, ignoring case and apostrophes, with ties broken by
`id`. The order is the same on every platform; no locale is involved.

### Names

Names are matched ignoring case, accents, apostrophes and punctuation:

```php
TanzaniaGeo::getDistrictByName('hanang');          // Hanang'
TanzaniaGeo::getRegionByName('DAR-ES-SALAAM');     // Dar es Salaam
TanzaniaGeo::getWardByName('Ng’anzo');             // Ng'anzo
```

### Ambiguous names

When several records share a name, a by-name lookup throws rather than guess:

```php
use TanzaniaDevKit\TanzaniaGeo\Exception\AmbiguousNameException;

TanzaniaGeo::getWardByName('Majengo');
// AmbiguousNameException: 20 wards are named "Majengo".
//   Pass within: to choose one, or read $exception->matches.

TanzaniaGeo::getWardByName('Majengo', within: 'TZ-DIS-TANGA-TANGA');   // the one in Tanga district

try {
    $ward = TanzaniaGeo::getWardByName($input);
} catch (AmbiguousNameException $exception) {
    $choices = $exception->matches;   // list<Location>, in name order
}
```

`within` takes the `id` of a region or district.

### Search

```php
TanzaniaGeo::searchWards('kino');                                    // prefix
TanzaniaGeo::searchLocations('salaam');                              // a later word: Dar es Salaam
TanzaniaGeo::searchWards('ma', within: 'TZ-REG-TANGA', limit: 10);
TanzaniaGeo::searchLocations('morogro', fuzzy: true);                // a typo still finds Morogoro
```

| Option | Meaning | Default |
|---|---|---|
| `within` | Only records inside this region or district | everywhere |
| `limit` | At most this many results; an `int` of 1 or more | no limit |
| `fuzzy` | Also return near-misses | `false` |

Pass options by name, as above. (They are ordinary parameters in the order
`within`, `limit`, `fuzzy`, so positional arguments also work.)

Results are ranked: exact match, then names starting with the query, then names
in which a later word starts with it, then names containing it, then (with
`fuzzy`) names within one or two edits. Within a rank, regions come before
districts before wards, then name order. An empty query returns `[]`.

Fuzzy matching allows one edit for queries of 4 to 7 characters and two for 8 or
more. Shorter queries are never matched fuzzily.

### Exceptions

| Exception | When |
|---|---|
| `Exception\AmbiguousNameException` (a `Exception\TanzaniaGeoException`, a `RuntimeException`) | A by-name lookup matches several records |
| `InvalidArgumentException` | `limit` is less than 1 |
| `TypeError` | An argument has the wrong type |

Argument types are enforced by PHP itself, so they follow PHP's rules. In a
file with `declare(strict_types=1)`, any wrong type is a `TypeError`. Without
it, PHP converts what it can before the library sees it: the string `'3'` is
accepted as `limit: 3`, and the integer `123` as the identifier `'123'` (which
is not found).

## Recipes

### Dependent dropdowns (registration, delivery or address forms)

A small JSON endpoint that the page calls when the user picks a region or a
district:

```php
// locations.php?region=TZ-REG-ARUSHA      -> districts of Arusha
// locations.php?district=TZ-DIS-ARUSHA-…  -> wards of that district
// locations.php                           -> regions
use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;

$region = $_GET['region'] ?? null;
$district = $_GET['district'] ?? null;

$options = match (true) {
    is_string($district) => TanzaniaGeo::getWardsByDistrict($district),
    is_string($region) => TanzaniaGeo::getDistrictsByRegion($region),
    default => TanzaniaGeo::getRegions(),
};

header('Content-Type: application/json');
echo json_encode(array_map(
    static fn ($location) => ['id' => $location->id, 'name' => $location->name],
    $options,
));
```

An empty or unknown `id` gives an empty list, so an unselected dropdown needs no
special case.

Rendered on the server instead:

```php
<select name="region_id">
    <?php foreach (TanzaniaGeo::getRegions() as $region): ?>
        <option value="<?= htmlspecialchars($region->id) ?>"><?= htmlspecialchars($region->name) ?></option>
    <?php endforeach ?>
</select>
```

### Showing a stored location

Store the ward's `id`. To display it:

```php
$path = TanzaniaGeo::getLocationHierarchy('TZ-WRD-ARUSHA-ARUMERU-AKHERI') ?? [];

echo implode(', ', array_map(static fn ($location) => $location->name, array_reverse($path)));
// Akheri, Arumeru, Arusha
```

### Autocomplete endpoint

```php
function suggest(string $text): array
{
    $suggestions = [];
    foreach (TanzaniaGeo::searchLocations($text, limit: 8, fuzzy: true) as $location) {
        $path = TanzaniaGeo::getLocationHierarchy($location->id) ?? [];
        $suggestions[] = [
            'id' => $location->id,
            'label' => implode(', ', array_map(static fn ($part) => $part->name, array_reverse($path))),
        ];
    }

    return $suggestions;
}
```

### Validating submitted input

Never trust the three identifiers a form sends to agree with each other:

```php
function isValidAddress(string $regionId, string $districtId, string $wardId): bool
{
    $ward = TanzaniaGeo::getWardById($wardId);

    return $ward !== null && $ward->districtId === $districtId && $ward->regionId === $regionId;
}
```

### Filtering your own records by region

For a clinic, school or delivery system that stores a `ward_id` per record:

```php
$wardIds = array_map(static fn ($ward) => $ward->id, TanzaniaGeo::getWardsByRegion('TZ-REG-MWANZA'));

$placeholders = implode(',', array_fill(0, count($wardIds), '?'));
$statement = $pdo->prepare("SELECT * FROM patients WHERE ward_id IN ({$placeholders})");
$statement->execute($wardIds);
```

Storing `region_id` and `district_id` beside `ward_id` makes that a simple
`WHERE region_id = ?`. All three are on the `Ward` record.

### Copying the data into your own database

The package never needs a database, but you may want the names in yours for
joins and reports:

```php
$insert = $pdo->prepare('INSERT INTO locations (id, name, level, parent_id) VALUES (?, ?, ?, ?)');
foreach (TanzaniaGeo::getAllLocations() as $location) {
    $insert->execute([$location->id, $location->name, $location->level, $location->parentId]);
}
```

Regions come first, then districts, then wards, so a foreign key on `parent_id`
is satisfied as the rows go in. The longest identifier is 48 characters.

## Size and speed

Measured on PHP 8.6, Apple silicon.

| | With OPcache (a web request) | Without (the command line) |
|---|---|---|
| The three dropdown calls: regions, a region's districts, a district's wards | about 0.15 ms, 30 kB | about 4 ms, 3 MB |
| Lookup by `id` | about 1 µs | about 2 µs |
| Search across every level | about 0.3 ms | about 0.8 ms |
| The same with `fuzzy` | about 0.7 ms | about 0.7 ms |
| `getWards()`: all 4,080 records as objects | about 1 ms | about 1 ms |

Installed size is 450 kB (92 kB zipped).

PHP starts from nothing on every request, so the data is stored as constant
arrays, already sorted and with search keys precomputed. OPcache keeps them in
shared memory: a request does not parse, decode or copy them, and a record
object is created only when a method returns it. Each level loads on first use,
so a request that only lists regions never touches the wards.

## Compatibility

| | |
|---|---|
| PHP | 8.2, 8.3, 8.4, 8.5, 8.6 |
| Extensions | None. In particular `mbstring` and `intl` are not needed. |
| Frameworks | Any or none. No global state other than a cache of record objects. |
| Static analysis | Fully typed; analysed with PHPStan at level `max` |
| Dependencies | None |

In a long-running process (Octane, Swoole, RoadRunner, a queue worker) the
library holds at most one object per record, about 1 MB if every ward has been
returned at least once.

## Data and versions

This package embeds one release of the canonical TanzaniaGeo dataset, which is
maintained in the [tanzania-geo-data](https://github.com/TanzaniaDevKit/tanzania-geo-data) repository.

| Package | Dataset | API contract |
|---|---|---|
| 0.1.0 | 0.1.0 | 1.0.0 |

```php
$info = TanzaniaGeo::getDatasetInfo();

$info->datasetVersion;    // '0.1.0'
$info->contractVersion;   // '1.0.0'
$info->recordCounts;      // ['regions' => 31, 'districts' => 154, 'wards' => 4080]
TanzaniaGeo::VERSION;     // '0.1.0', the package itself
```

Every TanzaniaGeo SDK implements the same API contract ([`docs/api-contract.md`](https://github.com/TanzaniaDevKit/tanzania-geo-data/blob/main/docs/api-contract.md)
in the data repository) and passes the same 433 shared test cases, so a query
gives the same answer in PHP, JavaScript, Python and Dart.

Data problems (a misspelled, missing or misplaced ward) are fixed in the
dataset, not here. Please report them to the
[tanzania-geo-data](https://github.com/TanzaniaDevKit/tanzania-geo-data/issues/new/choose) repository with its
_Data correction_ issue template.

## About the data

The TanzaniaGeo geographical dataset was compiled by consulting geographical
information published in National Bureau of Statistics (NBS) books and
publications. The project structures this information into developer-friendly
formats to make Tanzanian geographical data easier to access and integrate into
software applications.

TanzaniaGeo is an independent community project. NBS does not endorse, own,
maintain or sponsor it, and the records have not been checked one by one against
a current official list. Open data-quality questions are listed in
[`docs/data-quality.md`](https://github.com/TanzaniaDevKit/tanzania-geo-data/blob/main/docs/data-quality.md) in the
`tanzania-geo-data` repository.

## Development

```bash
composer install
```

| Command | Does |
|---|---|
| `composer data:sync` | Copy a dataset release from `../tanzania-geo-data` into `data/`, verifying checksums |
| `composer data:generate` | Regenerate `src/Internal/Data/` from `data/` |
| `composer data:check` | Verify both are current |
| `composer lint` | Code style check (PHP-CS-Fixer, PER-CS); `composer format` fixes |
| `composer analyse` | PHPStan at level `max`, including static typing tests |
| `composer test` | Unit tests and the 433 contract cases |
| `composer test:package` | Build the distribution, check its contents, install it into an empty project |
| `composer check` | All of the above |

`data/` and `src/Internal/Data/` are never edited by hand. Everything under
`TanzaniaDevKit\TanzaniaGeo\Internal` is private to the package and may change
in any release.

## TanzaniaGeo repositories

| Repository | What it is |
|---|---|
| [tanzania-geo-data](https://github.com/TanzaniaDevKit/tanzania-geo-data) | The canonical dataset, the API contract and the cross-SDK checks |
| [tanzania-geo-js](https://github.com/TanzaniaDevKit/tanzania-geo-js) | JavaScript and TypeScript SDK |
| [tanzania-geo-python](https://github.com/TanzaniaDevKit/tanzania-geo-python) | Python SDK |
| [tanzania-geo-php](https://github.com/TanzaniaDevKit/tanzania-geo-php) | PHP SDK |
| [tanzania-geo-laravel](https://github.com/TanzaniaDevKit/tanzania-geo-laravel) | Laravel integration |
| [tanzania-geo-dart](https://github.com/TanzaniaDevKit/tanzania-geo-dart) | Dart and Flutter SDK |
| [tanzania-geo-docs](https://github.com/TanzaniaDevKit/tanzania-geo-docs) | Documentation and data explorer |

## Contributing

TanzaniaGeo is a community project: corrections, improvements, tests,
documentation and integrations are welcome. Report a bug or suggest a feature
with this repository's issue templates, and see
[CONTRIBUTING.md](CONTRIBUTING.md) for how to set up, what a change needs and
where each kind of change belongs.

## Releasing

Nothing is published automatically, and nothing has been published yet.
Packagist reads releases from Git tags of a public repository, and this package
is not registered there. The first release needs the status of the bundled dataset
to be settled (the MIT License of the software does not cover it) and the
repository to be registered on Packagist by a maintainer; `composer release:check` refuses until then. See
[CONTRIBUTING.md](CONTRIBUTING.md#releasing).

## License

The software in this repository is released under the [MIT License](LICENSE).
Copyright (c) 2026 Fikiri SM.

**The MIT License does not cover the geographical dataset** embedded in this
package. No license has been assigned to the dataset. Its source attribution and
status are in [DATA-NOTICE.md](DATA-NOTICE.md), and
[`LICENSING.md`](https://github.com/TanzaniaDevKit/tanzania-geo-data/blob/main/LICENSING.md) in
the `tanzania-geo-data` repository records what is still to be settled.
