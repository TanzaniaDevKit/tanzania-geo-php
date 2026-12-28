<?php

/**
 * Vendor one release of the canonical dataset into ./data and verify it.
 *
 *     php scripts/sync-data.php            copy from the data repository, verifying checksums
 *     php scripts/sync-data.php --verify   verify the vendored copy only (used in CI)
 *
 * The data repository is ../tanzania-geo-data, or $TANZANIA_GEO_DATA_DIR.
 * Nothing in ./data is ever edited by hand: corrections are made in the data
 * repository and arrive here through this script.
 */

declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const DATA = ROOT . '/data';

// vendored name => path in the data repository
const DATASET_FILES = [
    'regions.json' => 'data/generated/regions.json',
    'districts.json' => 'data/generated/districts.json',
    'wards.json' => 'data/generated/wards.json',
];
const OTHER_FILES = [
    'dataset.json' => 'data/metadata/dataset.json',
    'contract.json' => 'fixtures/contract.json',
    'search-fold.json' => 'fixtures/search-fold.json',
];

function fail(string $message): never
{
    fwrite(STDERR, "data: {$message}\n");
    exit(1);
}

/** @return array<string, mixed> */
function readJson(string $path): array
{
    $text = @file_get_contents($path);
    if ($text === false) {
        fail("cannot read {$path}");
    }
    $value = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($value)) {
        fail("{$path} is not a JSON object");
    }

    /** @var array<string, mixed> $value */
    return $value;
}

function sha256(string $path): string
{
    $hash = @hash_file('sha256', $path);
    if ($hash === false) {
        fail("cannot read {$path}");
    }

    return $hash;
}

/**
 * The versions composer.json says this package embeds.
 *
 * @return array{dataset-version: string, contract-version: string}
 */
function declaredVersions(): array
{
    $composer = readJson(ROOT . '/composer.json');
    $extra = is_array($composer['extra'] ?? null) ? $composer['extra'] : [];
    $declared = is_array($extra['tanzania-geo'] ?? null) ? $extra['tanzania-geo'] : [];
    $dataset = $declared['dataset-version'] ?? null;
    $contract = $declared['contract-version'] ?? null;
    if (!is_string($dataset) || !is_string($contract)) {
        fail('composer.json must declare extra.tanzania-geo.dataset-version and contract-version');
    }

    return ['dataset-version' => $dataset, 'contract-version' => $contract];
}

/** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
function verify(): array
{
    $dataset = readJson(DATA . '/dataset.json');
    $contract = readJson(DATA . '/contract.json');
    $lock = readJson(DATA . '/lock.json');
    $checksums = is_array($dataset['files'] ?? null) ? $dataset['files'] : [];
    $locked = is_array($lock['files'] ?? null) ? $lock['files'] : [];

    foreach (DATASET_FILES as $name => $source) {
        $entry = is_array($checksums[$source] ?? null) ? $checksums[$source] : [];
        $expected = $entry['sha256'] ?? null;
        if (!is_string($expected) || $expected === '') {
            fail("dataset.json has no checksum for {$source}");
        }
        if (sha256(DATA . "/{$name}") !== $expected) {
            fail("{$name} does not match the checksum in dataset.json");
        }
    }
    foreach (array_keys(DATASET_FILES + OTHER_FILES) as $name) {
        if (sha256(DATA . "/{$name}") !== ($locked[$name] ?? null)) {
            fail("{$name} does not match data/lock.json; run `composer data:sync`");
        }
    }
    if ($contract['dataset_version'] !== $dataset['dataset_version']) {
        fail('the contract fixtures were generated for another dataset version');
    }
    $declared = declaredVersions();
    if ($declared['dataset-version'] !== $dataset['dataset_version']) {
        fail("composer.json declares dataset {$declared['dataset-version']}");
    }
    if ($declared['contract-version'] !== $contract['contract_version']) {
        fail("composer.json declares contract {$declared['contract-version']}");
    }

    return [$dataset, $contract];
}

function sync(): void
{
    $configured = getenv('TANZANIA_GEO_DATA_DIR');
    $source = is_string($configured) && $configured !== '' ? $configured : ROOT . '/../tanzania-geo-data';
    if (!is_file("{$source}/data/metadata/dataset.json")) {
        fail("no dataset found at {$source}; set TANZANIA_GEO_DATA_DIR");
    }
    if (!is_dir(DATA) && !mkdir(DATA)) {
        fail('cannot create data/');
    }
    $files = [];
    foreach (DATASET_FILES + OTHER_FILES as $name => $relative) {
        if (!copy("{$source}/{$relative}", DATA . "/{$name}")) {
            fail("cannot copy {$relative}");
        }
        $files[$name] = sha256(DATA . "/{$name}");
    }
    $dataset = readJson(DATA . '/dataset.json');
    $contract = readJson(DATA . '/contract.json');
    $lock = [
        'datasetVersion' => $dataset['dataset_version'],
        'schemaVersion' => $dataset['schema_version'],
        'contractVersion' => $contract['contract_version'],
        'files' => $files,
    ];
    // Two-space indent, like the lock files of the other SDKs.
    $json = json_encode($lock, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $json = (string) preg_replace_callback('/^(?: {4})+/m', static fn(array $m): string => str_repeat(' ', intdiv(strlen($m[0]), 2)), $json);
    file_put_contents(DATA . '/lock.json', $json . "\n");
}

$arguments = $_SERVER['argv'] ?? [];
if (!is_array($arguments) || !in_array('--verify', $arguments, true)) {
    sync();
}
[$dataset, $contract] = verify();
$datasetVersion = is_string($dataset['dataset_version']) ? $dataset['dataset_version'] : '?';
$contractVersion = is_string($contract['contract_version']) ? $contract['contract_version'] : '?';
$caseCount = is_int($contract['case_count']) ? $contract['case_count'] : 0;
echo "data: dataset {$datasetVersion}, contract {$contractVersion} ({$caseCount} cases), checksums verified\n";
