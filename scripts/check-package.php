<?php

/**
 * Build the package as Composer would distribute it and prove it works when
 * installed, with nothing else around.
 *
 *     php scripts/check-package.php
 *
 * 1. composer.json is valid.
 * 2. The distribution archive holds exactly the expected files.
 * 3. A new, empty project can install the archive with Packagist disabled (so
 *    the package has no dependencies) and use it.
 */

declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const PACKAGE = 'tanzaniadevkit/tanzania-geo';

/** The whole distribution. Anything else in the archive is a mistake. */
const EXPECTED_FILES = [
    'CHANGELOG.md',
    'DATA-NOTICE.md',
    'LICENSE',
    'README.md',
    'composer.json',
    'src/DatasetInfo.php',
    'src/District.php',
    'src/Exception/AmbiguousNameException.php',
    'src/Exception/TanzaniaGeoException.php',
    'src/Internal/Data/Districts.php',
    'src/Internal/Data/Fold.php',
    'src/Internal/Data/Meta.php',
    'src/Internal/Data/Regions.php',
    'src/Internal/Data/Wards.php',
    'src/Internal/Matcher.php',
    'src/Internal/Normalizer.php',
    'src/Internal/Store.php',
    'src/Location.php',
    'src/Region.php',
    'src/TanzaniaGeo.php',
    'src/Ward.php',
];

function fail(string $message): never
{
    fwrite(STDERR, "package: {$message}\n");
    exit(1);
}

function ok(string $message): void
{
    echo "  ok  {$message}\n";
}

/**
 * Run a command and return its output; stop if it fails.
 *
 * @param list<string> $command
 */
function run(array $command, string $directory): string
{
    // Standard error goes to a file, not a second pipe. Reading one pipe to
    // its end while the program fills the other leaves both waiting for ever.
    $errors = tempnam(sys_get_temp_dir(), 'tanzania-geo-stderr-');
    if ($errors === false) {
        fail('cannot create a temporary file');
    }
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', $errors, 'w']], $pipes, $directory);
    if (!is_resource($process)) {
        fail('cannot start ' . $command[0]);
    }
    $output = (string) stream_get_contents($pipes[1]);
    $status = proc_close($process);
    $output .= (string) file_get_contents($errors);
    unlink($errors);
    if ($status !== 0) {
        fail(implode(' ', $command) . " failed:\n{$output}");
    }

    return $output;
}

function removeTree(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    $entries = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($entries as $entry) {
        if (!$entry instanceof SplFileInfo) {
            continue;
        }
        $entry->isDir() && !$entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($directory);
}

/** @return array<array-key, mixed> */
function readJson(string $path): array
{
    $value = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

    return is_array($value) ? $value : fail("{$path} is not a JSON object");
}

$composer = getenv('COMPOSER_BINARY') ?: 'composer';
$work = sys_get_temp_dir() . '/tanzania-geo-php-' . bin2hex(random_bytes(6));
if (!mkdir($work) || !mkdir("{$work}/package") || !mkdir("{$work}/project")) {
    fail("cannot create {$work}");
}
register_shutdown_function(static fn() => removeTree($work));

echo "package: checking the distribution\n";

// 1 ---------------------------------------------------------------------------
run([$composer, 'validate', '--strict', '--no-check-publish', '--no-check-lock', '--no-interaction'], ROOT);
$manifest = readJson(ROOT . '/composer.json');
$requirements = is_array($manifest['require'] ?? null) ? array_keys($manifest['require']) : [];
if ($requirements !== ['php']) {
    fail('the package must require nothing but php; found: ' . implode(', ', $requirements));
}
ok('composer.json is valid and requires only php');

// 2 ---------------------------------------------------------------------------
run([$composer, 'archive', '--format=zip', "--dir={$work}", '--file=package', '--no-interaction'], ROOT);
$zip = new ZipArchive();
if ($zip->open("{$work}/package.zip") !== true) {
    fail('cannot open the archive');
}
// Packagist serves what `git archive` produces: tracked files, minus those
// marked export-ignore. `composer archive` applies export-ignore but also packs
// untracked local files (vendor/, caches), so leave out what .gitignore names.
$ignored = array_values(array_filter(array_map(trim(...), file(ROOT . '/.gitignore') ?: [])));
$isIgnored = static function (string $path) use ($ignored): bool {
    foreach ($ignored as $pattern) {
        $anchored = ltrim($pattern, '/');
        if (str_starts_with($pattern, '/') ? str_starts_with($path, $anchored) : basename($path) === $pattern) {
            return true;
        }
    }

    return false;
};
$files = [];
for ($index = 0; $index < $zip->numFiles; $index++) {
    $name = (string) $zip->getNameIndex($index);
    if (!str_ends_with($name, '/') && !$isIgnored($name)) {
        $files[] = $name;
    }
}
sort($files, SORT_STRING);
if ($files !== EXPECTED_FILES) {
    fail(
        "the archive does not hold the expected files.\n  unexpected: "
        . (implode(', ', array_slice(array_diff($files, EXPECTED_FILES), 0, 20)) ?: '-') . "\n  missing: "
        . (implode(', ', array_diff(EXPECTED_FILES, $files)) ?: '-'),
    );
}
$zip->extractTo("{$work}/package", $files);
$zip->close();
$size = 0;
$unpacked = 0;
$dist = new ZipArchive();
$dist->open("{$work}/dist.zip", ZipArchive::CREATE);
foreach ($files as $file) {
    $unpacked += (int) filesize("{$work}/package/{$file}");
    $dist->addFile("{$work}/package/{$file}", $file);
    if (str_ends_with($file, '.php')) {
        run([PHP_BINARY, '-l', "{$work}/package/{$file}"], $work);
    }
}
$dist->close();
$size = (int) filesize("{$work}/dist.zip");
ok(sprintf('the distribution is exactly %d files (%.1f kB zipped, %.1f kB unpacked)', count($files), $size / 1000, $unpacked / 1000));

// 3 ---------------------------------------------------------------------------
file_put_contents("{$work}/project/composer.json", json_encode([
    'name' => 'tanzania-geo/package-check',
    'description' => 'A throwaway project that installs the package.',
    'repositories' => [
        ['type' => 'path', 'url' => '../package', 'options' => ['symlink' => false, 'versions' => [PACKAGE => '0.0.0-dev']]],
        ['packagist.org' => false],
    ],
    'require' => [PACKAGE => '*'],
    'minimum-stability' => 'dev',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
run([$composer, 'install', '--no-dev', '--no-interaction', '--no-progress', '--no-plugins', '--no-scripts'], "{$work}/project");

$installed = readJson("{$work}/project/vendor/composer/installed.json");
$packages = is_array($installed['packages'] ?? null) ? array_column($installed['packages'], 'name') : [];
$packages = array_values(array_filter($packages, is_string(...)));
if ($packages !== [PACKAGE]) {
    fail('expected only ' . PACKAGE . ' to be installed; found: ' . implode(', ', $packages));
}
ok('installs into an empty project with Packagist disabled: no dependencies');

// Written without strict_types on purpose: most applications call the library that way.
file_put_contents("{$work}/project/smoke.php", <<<'PHP'
    <?php

    require __DIR__ . '/vendor/autoload.php';

    use TanzaniaDevKit\TanzaniaGeo\Exception\AmbiguousNameException;
    use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;

    $check = static function (bool $condition, string $what): void {
        if (!$condition) {
            fwrite(STDERR, "smoke test failed: {$what}\n");
            exit(1);
        }
    };

    $source = (new ReflectionClass(TanzaniaGeo::class))->getFileName();
    $check(str_contains((string) $source, '/vendor/tanzaniadevkit/tanzania-geo/src/'), "loaded from {$source}");
    $check(count(TanzaniaGeo::getRegions()) === 31, 'regions');
    $check(count(TanzaniaGeo::getDistricts()) === 154, 'districts');
    $check(count(TanzaniaGeo::getWards()) === 4080, 'wards');
    $check(TanzaniaGeo::getWardById('TZ-WRD-ARUSHA-ARUMERU-AKHERI')?->regionId === 'TZ-REG-ARUSHA', 'ward by id');
    $check(TanzaniaGeo::searchLocations('morogro', fuzzy: true)[0]->name === 'Morogoro', 'fuzzy search');
    $check(TanzaniaGeo::getDistrictByName('hanang')?->name === "Hanang'", 'name lookup');
    try {
        TanzaniaGeo::getWardByName('Majengo');
        $check(false, 'ambiguous name was not reported');
    } catch (AmbiguousNameException $exception) {
        $check(count($exception->matches) === 20, 'ambiguous matches');
    }
    $classes = array_filter(get_declared_classes(), static fn ($class) => (new ReflectionClass($class))->isUserDefined()
        && !str_starts_with($class, 'TanzaniaDevKit\\TanzaniaGeo\\') && !str_starts_with($class, 'Composer'));
    $check($classes === [], 'unexpected classes loaded: ' . implode(', ', $classes));
    echo json_encode(TanzaniaGeo::getDatasetInfo()), "\n";
    PHP);

$expected = '{"dataset_version":"0.1.0","schema_version":"1.0.0","contract_version":"1.0.0","country_code":"TZ",'
    . '"record_counts":{"regions":31,"districts":154,"wards":4080}}';
$variants = [
    'with the default configuration' => [],
    'with no php.ini (-n)' => ['-n'],
    'with OPcache on' => ['-d', 'opcache.enable_cli=1'],
];
foreach ($variants as $description => $options) {
    $output = trim(run([PHP_BINARY, ...$options, 'smoke.php'], "{$work}/project"));
    if ($output !== $expected) {
        fail("the installed package printed unexpected output {$description}:\n{$output}");
    }
    ok("the installed package works {$description}");
}

echo "Package checks passed.\n";
