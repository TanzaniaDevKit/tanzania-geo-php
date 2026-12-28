# Security

## Scope

`tanzaniadevkit/tanzania-geo` is a data lookup library with no dependencies. It
makes no network requests, reads no files other than its own classes, writes
nothing, and runs no code when it is merely installed or autoloaded.

Worth reporting:

- Input to any public method that causes excessive CPU or memory use.
- A weakness in the build or release workflow, or in how the embedded dataset is
  verified.
- Any credential committed by mistake.

A wrong place name is a data issue. Report it to the
[data repository](https://github.com/TanzaniaDevKit/tanzania-geo-data/issues/new/choose).

## Using it safely

- Names in the dataset are plain text. Escape them for the context you print
  them in (`htmlspecialchars()` in HTML), as with any other data.
- Identifiers submitted by a browser are untrusted input. Look them up
  (`getWardById()` returns `null` for anything unknown) rather than passing
  them on, and check that a ward, district and region agree with each other.
  See "Validating submitted input" in the README.

## Reporting

Please do not open a public issue. Use **Security → Report a vulnerability** in
this repository (GitHub private vulnerability reporting). The report is visible
only to the maintainers.

## Supply chain

- The embedded dataset is verified against SHA-256 checksums on every CI run.
- The package has no dependencies. Development tools are audited in CI
  (`composer audit`).
- Releases are Git tags; no publishing token exists in the repository or its
  workflows.
