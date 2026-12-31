# Contributing

Thank you for helping to improve TanzaniaGeo. It is a free, community-driven
project, and contributions of every kind are welcome: bug fixes, improvements,
tests, documentation, and integrations built on this package.

## Ways to contribute

| You want to | Do this |
|---|---|
| Report a bug in this package | Open an issue with the *Bug report* template |
| Suggest an improvement or a new feature | Open an issue with the *Feature request* template |
| Report a wrong, missing or misplaced place name | Open a _Data correction_ issue in [tanzania-geo-data](https://github.com/TanzaniaDevKit/tanzania-geo-data/issues/new/choose) |
| Fix or add something yourself | Open a pull request; the sections below say what it needs |
| Report a security problem | Follow [SECURITY.md](SECURITY.md); do not open a public issue |

## Where a change belongs

| You want to change | Where |
|---|---|
| A place name, a missing or misplaced ward | The data repository, `tanzania-geo-data`. Never here. |
| What a method returns, how search ranks, how names match | The API contract in the data repository first (`docs/api-contract.md`), then every SDK. |
| PHP-specific behaviour: types, packaging, performance, docs | Here. |
| Laravel features: facade, service provider, config, caching | The Laravel package, which depends on this one. |

`data/` and `src/Internal/Data/` are produced by scripts. A pull request that
edits them by hand will fail CI.

## Working on the code

```bash
composer install
composer check        # everything CI runs
```

Or one step at a time: `composer data:check`, `composer lint`,
`composer analyse`, `composer test`, `composer test:package`.

Requirements for a change:

- `composer check` passes.
- New behaviour has a test. Shared behaviour is tested by the contract fixtures
  (`tests/ContractTest.php`); PHP-specific behaviour goes in `tests/ApiTest.php`;
  the types a user sees go in `tests/StaticTypes.php`, which PHPStan checks.
- No dependencies and no PHP extensions. `tests/ApiTest.php` fails if `src/`
  calls a function from an optional extension such as `mbstring`, and
  `composer test:package` fails if the package requires anything but `php`.
- The code must run on PHP 8.2. CI tests every supported version.
- Nothing is computed per request that could be computed when the data is
  generated. PHP starts from nothing on every request; see the header of
  `scripts/generate-data.php`.
- Everything under `src/Internal` is private. Public API is the `TanzaniaGeo`
  class, the record classes and the exceptions.

## Updating the dataset

1. A new dataset release is made in the data repository.
2. `composer data:sync` copies it into `data/` and verifies every checksum.
3. `composer data:generate` regenerates `src/Internal/Data/`.
4. Update `extra.tanzania-geo` in `composer.json`, the version table in
   `README.md`, and `CHANGELOG.md`.
5. `composer check`.

Until the data repository publishes tagged releases, `data:sync` reads a local
checkout (`../tanzania-geo-data` or `$TANZANIA_GEO_DATA_DIR`). It should be
changed to fetch a tagged release once one exists.

## Versioning

| Change | Version |
|---|---|
| A method removed or renamed; a result changes for the same data | major |
| New method or option; a new dataset minor version | minor |
| Fixes, documentation, performance | patch |
| A new dataset major version (identifiers retired or moved) | major |

Composer takes the package version from the Git tag, so `composer.json` has no
`version` field. `TanzaniaGeo::VERSION` must match the tag; the release check
enforces it.

## Releasing

A release is a deliberate step taken by a maintainer. Nothing publishes on its own.

Packagist is different from npm and PyPI: there is no upload step. Once a
repository is registered on packagist.org, **every Git tag pushed to it is
published immediately**. So the safeguards come before the tag:

1. The status of the bundled dataset is settled in the data repository, the
   new `data/dataset.json` is synced here, and `DATA-NOTICE.md` says so. The MIT
   License of the software does not cover the dataset.
2. `composer.json` says `"license": "MIT"`, and `LICENSE` and `DATA-NOTICE.md`
   are present.
3. Set the version in `TanzaniaGeo::VERSION`, date its section in
   `CHANGELOG.md`, and remove the "not published" notice from `README.md`.
4. `composer check`, then `composer release:check v<version>`. It must print
   "is ready". Today it refuses.
5. Commit, tag `v<version>`, push the tag.
6. First release only: register the repository at
   <https://packagist.org/packages/submit> and enable its GitHub hook, so that
   later tags are picked up.

Pushing a tag runs `.github/workflows/release.yml`, which repeats every check
and drafts a GitHub release. It does not upload anything and holds no
Packagist credentials.

## Conduct and security

See [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) and [SECURITY.md](SECURITY.md).
