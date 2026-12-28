# Changelog

This package follows [semantic versioning](https://semver.org). Each release
states the dataset and API contract versions it embeds.

## [0.1.0] - unreleased draft

Dataset 0.1.0 · API contract 1.0.0. Not published.

### Added

- Lookup, listing and search for 31 regions, 154 districts and 4,080 wards,
  through static methods of `TanzaniaDevKit\TanzaniaGeo\TanzaniaGeo`.
- `getRegions`, `getRegionById`, `getRegionByName`, `searchRegions`.
- `getDistricts`, `getDistrictById`, `getDistrictByName`, `getDistrictsByRegion`,
  `searchDistricts`.
- `getWards`, `getWardById`, `getWardByName`, `getWardsByDistrict`,
  `getWardsByRegion`, `searchWards`.
- `getAllLocations`, `getLocationById`, `getLocationHierarchy`, `getChildren`,
  `getParent`, `searchLocations`.
- `getDatasetInfo`, `searchKey`, `TanzaniaGeo::VERSION`.
- Search options `within`, `limit` and `fuzzy`.
- Immutable records `Region`, `District`, `Ward` (all `Location`), with
  `toArray()` and JSON encoding in the canonical field names.
- `AmbiguousNameException` (a `TanzaniaGeoException`).

### Development tooling (not part of the installed package)

- `scripts/check-package.php`: the helper that runs Composer and PHP read
  standard output and standard error through two pipes, one after the other,
  and would wait for ever if a command wrote more than a pipe buffer of
  errors. Standard error now goes to a temporary file. Found while building
  the Laravel package (2026-12-26); it never occurred here. No change to
  `src/`, the data or any result.
