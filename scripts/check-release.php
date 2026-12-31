<?php

/**
 * Refuse a release that is not ready.
 *
 *     php scripts/check-release.php v0.1.0
 *
 * Run it BEFORE creating the tag. Packagist publishes a version the moment its
 * Git tag reaches a public, registered repository; nothing can stop it
 * afterwards. The release workflow runs this again as a second check.
 */

declare(strict_types=1);

use TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo;

require __DIR__ . '/../vendor/autoload.php';

const ROOT = __DIR__ . '/..';

$arguments = $_SERVER['argv'] ?? [];
$tag = is_array($arguments) && is_string($arguments[1] ?? null) ? $arguments[1] : '';
if ($tag === '') {
    fwrite(STDERR, "usage: php scripts/check-release.php v<version>\n");
    exit(2);
}

$composer = json_decode((string) file_get_contents(ROOT . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$license = is_array($composer) ? ($composer['license'] ?? null) : null;
$changelog = (string) file_get_contents(ROOT . '/CHANGELOG.md');
$readme = (string) file_get_contents(ROOT . '/README.md');
$version = TanzaniaGeo::VERSION;

// The dataset this package embeds. Its licensing status is recorded in the
// canonical metadata, which is vendored here with the data.
$dataset = json_decode((string) file_get_contents(ROOT . '/data/dataset.json'), true, flags: JSON_THROW_ON_ERROR);
$licenses = is_array($dataset) ? ($dataset['license'] ?? null) : null;
$dataLicense = is_array($licenses) && is_array($licenses['data'] ?? null) ? $licenses['data'] : [];
$dataStatus = is_string($dataLicense['status'] ?? null) ? $dataLicense['status'] : 'missing';

$problems = [];
if ($tag !== "v{$version}") {
    $problems[] = "the tag {$tag} does not match TanzaniaGeo::VERSION ({$version})";
}
if (preg_match('/^## \[' . preg_quote($version, '/') . '\] - (.*)$/m', $changelog, $heading) !== 1) {
    $problems[] = "CHANGELOG.md has no section for {$version}";
} elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($heading[1])) !== 1) {
    $problems[] = "the CHANGELOG.md section for {$version} has no release date (it says \"" . trim($heading[1]) . '")';
}
if ($dataStatus !== 'resolved' || !is_string($dataLicense['spdx'] ?? null)) {
    $problems[] = "the license of the bundled dataset is not resolved (data/dataset.json says \"{$dataStatus}\"): the MIT License of the software does not cover the dataset (see LICENSING.md in the data repository)";
}
if ($license !== 'MIT') {
    $problems[] = 'composer.json does not declare the MIT license';
}
if (!is_file(ROOT . '/LICENSE')) {
    $problems[] = 'there is no LICENSE file';
}
if (!is_file(ROOT . '/DATA-NOTICE.md')) {
    $problems[] = 'there is no DATA-NOTICE.md to accompany the bundled dataset';
}
if (str_contains($readme, 'not published to Packagist')) {
    $problems[] = 'README.md still carries the "not published" status notice';
}

if ($problems !== []) {
    fwrite(STDERR, "release: BLOCKED\n");
    foreach ($problems as $problem) {
        fwrite(STDERR, "  - {$problem}\n");
    }
    exit(1);
}
echo "release: {$tag} is ready\n";
