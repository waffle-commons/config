# Changelog — waffle-commons/config

All notable changes to this component are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Released in lockstep with the Waffle Commons umbrella tag.

## [Unreleased]

### Deprecated

- M-console-ops-07: `Trait\ParserTrait` is deprecated, with the native `#[\Deprecated]` attribute: a class that uses it is told when it loads. It is removed in 1.0.0-RC1 (no framework class uses it).
- `DotEnv`'s handling of the unprefixed `DEBUG` variable, a second debug switch beside `APP_DEBUG`: it is removed in 1.0.0-RC1. Use `APP_DEBUG` (BC ledger 10.5).

### Removed

- `YamlParser` no longer implements `Contracts\Parser\YamlParserInterface`, which contracts deleted in 0.1.0-beta8 (D-114); it stays a concrete final class.

### Security
- S-B1-02 (MEDIUM, queue).
- S-B1-07 (LOW, queue).
- S-B1-08 (LOW, queue).
- S-A03-04 (LOW, config).
- Second audit, S-A03-01 (MEDIUM, skeleton).

### Fixed
- `YamlParser::parseFile()` fails closed: a configuration path that exists but is not a readable file (permissions, a directory, a broken mount) or a document whose root is not a map now throws `InvalidConfigurationException` instead of booting on an empty configuration; a missing file and an empty document still yield `[]` (M-console-ops-08).
- The `YamlParser` class docblock describes what it is, a wrapper around ext-yaml, not a hand-written parser (M-console-ops-07, in part).

### Changed
- `Config::getArray()` follows the 0.1.0-beta8 contract (D-048): its default and result are arrays of YAML values (`array<array-key, string|int|float|bool|array|null>`), and an array holding anything else, such as the object ext-yaml decodes a timestamp into when `yaml.decode_timestamp` is 2, throws `InvalidConfigurationException` instead of being returned.
- `Config` looks keys up through a typed walker (`array|string|int|float|bool|null`) and one shared type-mismatch exception builder: no `mixed` and no `@var` narrowing remain; behaviour and messages are unchanged (M-console-ops-05).
- **Breaking:** requires PHP `^8.5.14` (was `^8.5`), the security release of December 2026.
- CI: TruffleHog v3.100.1 (pinned with its `version:` input), igor-php 0.11.0 (pinned for every step of the igor job), Composer 2.11.2 and the Codecov CLI v11.3.2, each a fixed release.
- Development dependencies: PHPUnit 12.5.45, psalm 6.21.4, igor-php `^0.11.0` and mago `^1.61`. `phpunit.xml` drops `cacheResult`, the PHPUnit 12.5 default.
- `composer igor` runs `scripts/igor-pinned.sh`: igor-php 0.11.0, the release pinned there, kept in `vendor/` after its first download.
- `composer mago` runs `scripts/mago-pinned.sh`: Mago 1.61.0, the release pinned there, checked against its SHA-256 before it runs, kept in `vendor/` after its first download.
- `igor.json`: `Psr\` is back among the safe namespaces, which igor's own defaults include.

## [0.1.0-beta7] — 2026-11

### Changed
- Lockstep version bump with the Beta-7 wave. No behavioural changes in this component since `0.1.0-beta6`. Development only: the toolchain moved to mago 1.59, psalm 6.20 and igor-php 0.10.1, and `phpunit.xml` now validates against the installed PHPUnit schema.

## [0.1.0-beta6] — 2026-09

**Theme: fail-secure configuration parsing.**

### Fixed
- `YamlParser` no longer swallows its own fail-secure exception: malformed YAML propagates `InvalidConfigurationException` instead of silently degrading to an empty (permissive-default) configuration (Beta6 audit FIX-01).

### Changed
- **Worker-safety audit coverage.** This component was never audited by `wfl igor`: it had no `igor-php/igor-php` in `require-dev`, so the ecosystem runner silently skipped it for four releases. It now ships `igor.json`, the `composer igor` script, and the dev dependency, and is part of the 0-KO gate.
- **Worker-safety annotation.** `Config::$parameters` is declared `#[WorkerSafe(scope: 'boot-time')]`: it is populated exclusively from the constructor and never written per request.

### Documentation
- The README now links into the central Diátaxis documentation tree (DOC-02).

## [0.1.0-beta5] — 2026-07-08

**Theme: zero-suppression analysis.**

### Changed
- `Config::resolveEnvPlaceholders()` now iterates the tree by key (`$config[$key] = …`) instead of by reference, removing the `@mago-ignore analysis:reference-constraint-violation` suppression. The recursively-resolved sub-tree is written back per slot, so the string branch can replace a value cleanly without the reference being pinned to a single type (POLICY-05).
- `DotEnv::load()` now splits each line into `$parts` and reads `$parts[1] ?? ''`, with the pre-existing `=` guard keeping the access total. This drops the `@mago-ignore analysis:possibly-undefined-int-array-index` suppression — both analyzer ignores in this component are now gone (POLICY-05).
- Enabled the `cyclomatic-complexity` linter rule in [`mago.toml`](./mago.toml) with `threshold = 50`.

## [0.1.0-beta4] — 2026-06-13

### Changed
- Lockstep version bump with the Beta-4 wave (security hardening, worker-mode diagnostics, and DX tooling landed in sibling components). No behavioural changes in this component since `0.1.0-beta3`.

## [0.1.0-beta3] — 2026-06-07

**Theme: identity federation & stateless persistence (ecosystem wave).**

### Changed
- Lockstep version bump; `composer.lock` refreshed with the beta-3 dependency wave.

## [0.1.0-beta2.1] — 2026-05-30

### Changed
- Lockstep re-tag of `0.1.0-beta2` (umbrella housekeeping patch) — no source changes in this component.

## [0.1.0-beta2] — 2026-05-29

### Changed
- Lockstep version bump only. No behavioural changes since `0.1.0-beta1`.
- `composer.lock` refreshed to align with the ecosystem-wide dependency wave.

## [0.1.0-beta1]

See the umbrella [CHANGELOG](../CHANGELOG.md#010-beta1) for the full Beta-1 narrative — process-environment mutation removed (`putenv` / `$_ENV` / `$_SERVER`), `DotEnv::load()` now returns a read-only map injected into `Config`, resolving the FrankenPHP worker-mode thread-safety hazard.
