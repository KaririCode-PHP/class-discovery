# Changelog

All notable changes to `kariricode/class-discovery` are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

The next release is 4.0.0: a cache directory that its group can write is refused
(README, *Upgrading*).

### Added

- `ImplementationIndex::of($result)` lists the classes that implement each interface: directly,
  through a parent, or through an interface that extends it. It reads the metadata of the result and
  does not load the scanned classes, so a container can find the only implementation of a port
  without reflection mode (ADR-014, proposed).

### Changed

- **Breaking:** `FileCacheStrategy` refuses a cache directory that its group can write
  (8721), because every member of the group can replace cached results there. Remove
  the permission with `chmod g-w`, or let the package create the directory (0700).
- `kariricode/contract` ^3.0 is required, and 2.x is no longer accepted. This package used none of
  the types that 3.0 removes, so nothing else changes with it. While another package of a project
  asks for 2.x, Composer keeps the release before this one.

- The classes of a result, and its errors, are in name order. They used to follow the order in which
  the file system gives its entries, which differs between machines. A result that an earlier
  release cached is scanned again.

### Fixed

- A class that two files declare is named in `getErrors()`, and the file whose path sorts first is
  kept. The scan used to keep the last one in silence, so the metadata could describe a file that the
  autoloader never loads. Code that refuses a result with errors now refuses such a tree.
- Report unreadable directories and filter namespaces before loading.

## [3.4.0] - 2026-12-28

Two things change for code that works with 3.3 (README, *Upgrading*): a discovery
option set to `null` is refused (8740), and `getErrors()` has entries for files
and classes that 3.3 left out in silence, so code that refuses a result with
errors now refuses such a scan.

### Fixed

- `getErrors()` names what a scan leaves out, so an incomplete scan can be told
  from a complete one: a file over the size limit or one that cannot be read, by
  its path, and in reflection mode a class that the autoloader does not find, by
  its name. A result cached by an earlier release is scanned again.
- The scan cache key covers `maxFileSize` and `maxFiles`. After a limit was
  raised, the cache kept serving the incomplete result until it expired.
- `FileCacheStrategy::set()` stores nothing when a result cannot be serialized,
  such as one whose attribute instance holds a closure. A reflection scan with a
  file cache used to end there with PHP's `Exception`.
- Reject an explicitly supplied `null` for any documented discovery option
  with existing configuration failure 8740 (Specification §31.1, E-095).
  Omit the key for the default; the accepted environment string forms remain.

### Security

- Inspect restored attribute-argument arrays with an explicit depth-first
  stack. Reject active reference cycles, preserve shared acyclic references
  and deep valid arguments, and purge cyclic repeated-attribute histories.
  An invalid cache entry is a miss rather than an unbounded traversal.
- Record the maintainer-approved risk-based vulnerability remediation targets
  (ASVS 5.0 V15.1.1).

- Execute the existing fault-injection and rejection controls as the explicit
  `fail-closed` security group in the Composer security gate.

### Changed

- Adopt signed KaririCode DevKit 1.15.0 and its first-party cognitive complexity rule
  (Specification 4.10.1, §13, E-099), replacing the abandoned dependency without
  changing the remaining locked tools or existing quality thresholds.
- Complete the class-level API reference with explicit preconditions,
  thread-safety, effects, examples and decision references.
- Keep the original performance reference, benchmark workloads, PHP modes and
  one-percent tolerance. The cache-integrity changes are measured against
  that unchanged methodology; no new performance baseline is introduced.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- README, *Limits*, states that the file cache accepts a directory that its group
  can write, and that an unreadable directory stops every scanner but
  `DirectoryScanner` with PHP's `UnexpectedValueException`.
- The README opens with what the package is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101).

## [3.3.0] - 2026-12-22

### Added

- `AttributeMetadata::occurrences()` lists every application of an attribute
  on an element, in source order, and `AttributeMetadata::$previous` links
  each one to the one before it.
- `new FileScanner(members: false)` reads each file up to the body of its type
  and leaves `methods`, `properties` and `traits` empty. Over 426 files it
  takes 7.9 ms, where the complete scan takes 31.8 (ADR-013).
- `benchmarks/competition`: the same directory scanned by Composer's
  class-map-generator, Classy, Nette RobotLoader, League ConstructFinder and
  Spatie's StructureDiscoverer.

### Fixed

- `ReflectionScanner` keeps the arguments and the instance of every
  application of a repeated attribute. The metadata maps attributes by name,
  so of two `#[Route]` on a method only the last was there. The map still
  gives the last one.
- The scan cache key carries the format of the metadata: a result cached by
  an earlier release is scanned again instead of served without the
  repetitions.
- `ClassDiscoveryServiceProvider` refuses a container entry of another type
  under `DependencyAnalyzer` with
  `InvalidConfigurationException::notADependencyAnalyzer()` (8740). It used to
  build `CircularDetector` over a new analyzer without a word, so an
  application's own binding was ignored.

### Changed

- The default scan limits are written once, as `FileScanner::MAX_FILE_SIZE`
  and `FileScanner::MAX_FILES_PER_SCAN`; `AttributeScanner` and
  `ConfiguratorBridge` read them. The values are the same.
- `AttributeFilter`, `InterfaceFilter` and `CompositeFilter` refuse a file by
  its text, before it is tokenized. An attribute that three of 426 files have
  is found in 2.9 ms instead of 42.0. A filter is no longer asked about a file
  that another one refuses this way.
- The complete scan runs 27% fewer instructions: the ids of the tokens are a
  list of their own, looked up in tables.
- `ReflectionScanner` reads only the names from the files: 29.8 ms instead of
  73.7 for 1,000 classes already loaded.

## [3.2.1] - 2026-12-20

### Changed

- SECURITY.md: private vulnerability reports go to security@kariricode.org,
  and a "Policy boundaries" section states what the policy covers.
  Documentation only; no runtime changes.

## [3.2.0] - 2026-12-18

### Added

- `ClassDiscoveryServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (framework ADR-021); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [3.1.0] — 2026-12-17

The package declares KaririCode Specification 4.8.1. Its failures state
their rules in fixed texts, keep their data typed and name the family of who
can fix them; the loops of the scanner no longer copy what they collect
([ADR-011](docs/adr/ADR-011-specification-4-8-1-failures.md)).

### Added

- Typed data on every failure: `PathNotFoundException::$path`,
  `SymlinkEscapeException::$link`, `$target` and `$root`,
  `ScanLimitExceededException::$reached` and `$limit`,
  `CacheIntegrityException::$key`, `InsecureCacheDirectoryException::$directory`,
  `CircularDependencyException::$cycles` and
  `InvalidConfigurationException::$option`.
- One named constructor per rule: `CacheIntegrityException::notAResult()`;
  `InsecureCacheDirectoryException::symbolicLink()`, `permissionsUnreadable()`,
  `worldWritable()` and `ownedByAnotherUser()`;
  `InvalidConfigurationException::notAnArray()`, `notAnInteger()`,
  `notABoolean()` and `notAString()`; `CircularDependencyException::among()`.
- `tests/Conformance/ExceptionShapeTest.php` (§8.4 and the names of §18,
  with what 4.0.0 completes listed) and `TestNamesTest.php` (§19.8); ADR-011,
  ADR-012; QD-V480.

### Changed

- `PathNotFoundException`, `SymlinkEscapeException`,
  `ScanLimitExceededException` and `CircularDependencyException` implement
  `Configuration`: a scan path, the limits, the tree and the classes belong
  to the application, and only a change of its setup fixes them
  (Specification 4.8.1 §8.4, E-075, E-076). Each keeps its 3.0 family until
  4.0.0; `Category::of()` reads Configuration first.
- No text repeats a rejected path or value (E-047): the path, the cache
  directory and the link stay in the typed properties, and the type of a
  rejected option is no longer named.
- A configuration section must name every option: an array with an integer
  key is refused like a value that is not an array (8740), where 3.0
  ignored those entries.
- `DirectoryScanner`, `FileScanner`, `ClassBodyParser`, `ImportTable` and
  `DependencyAnalyzer` append in their loops instead of copying the array
  they collect into (`KC-PERF-007`).
- `CacheBridge` and `ConfiguratorBridge` narrow their values with checks
  instead of inline `@var` tags (E-077).
- The instruction lane `class-discovery/opcache` scans 1,000 generated
  classes that its workload writes, instead of this package's `src/`, which
  grew with every release; its baseline is written again, and on the new
  corpus 3.1.0 counts 0.23% fewer instructions than 3.0.0 (ADR-012).
- The 276 tests carry `#[Test]` and are named by behaviour, without the
  `test` prefix (§19.8).
- `extra.kariricode.spec` is 4.8.1; the README carries the Spec badge; CI
  installs the kcode 1.9.0 PHAR pinned by its SHA-256.

### Deprecated

- `CacheIntegrityException::tampered()`, `InsecureCacheDirectoryException::because()`,
  `InvalidConfigurationException::option()` and
  `CircularDependencyException::chain()`, each replaced by the named
  constructors above; and the public constructor of every failure, private
  in 4.0.0. **Upgrade note:** build failures through their named
  constructors, and catch `Configuration` where you caught `NotFound` or
  `Runtime` for the four failures above.

## [3.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 2.x | 3.0 |
  |---|---|
  | `KaririCode\ClassDiscovery\Analyzer\` | `KaririCode\ClassDiscovery\Core\Analyzer\` |
  | `KaririCode\ClassDiscovery\Cache\` | `KaririCode\ClassDiscovery\Core\Cache\` |
  | `KaririCode\ClassDiscovery\Filter\` | `KaririCode\ClassDiscovery\Core\Filter\` |
  | `KaririCode\ClassDiscovery\Result\` | `KaririCode\ClassDiscovery\Core\Result\` |
  | `KaririCode\ClassDiscovery\Scanner\` | `KaririCode\ClassDiscovery\Core\Scanner\` |

- The tests mirror the new folders and `tests/` keeps only the three
  suites of §31 with the prelude of the examples and the fixtures and
  support they share (`Double` becomes `Support`, `Specimen` becomes
  `Support/Specimen`).
- Every method call, static call and `new` with three or more arguments
  in `src/` names them (§30): 32 calls.
- The lock moves to kariricode/contract 2.16.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [2.1.1] — 2026-12-16

Declares KaririCode Specification 4.6.0. Nothing in the public API is
added, removed or renamed.

### Changed

- `composer.json` declares KaririCode Specification 4.6.0
  (`extra.kariricode.spec`), and `docs/quality/QD-V460-COMPLIANCE.md`
  records the gates it asks for.
- Every public type carries one tier of Specification §32.3 (`@api` or
  `@internal`); the README gains the Compatibility and Limits sections.
- The PHP examples of the README run in CI (`kcode docs:examples:run`).
- CI runs KaririCode Devkit 1.8.0 with the Specification 4.6 gates
  (`spec:check`, `perf:audit`), installs kcode with a verified checksum
  and pins every action by commit SHA.
- The README follows the KaririCode layout, with one license line.
- `composer perf-cachegrind` (`kcode perf:cachegrind`, where Valgrind is
  installed) counts the instructions behind the README's performance
  figures and fails when they grow more than 1% over the committed
  baseline.

## [2.1.0] — 2026-12-08

Upgrading changes one result: a `NamespaceFilter` prefix keeps its own namespace and the ones below it, so `App\Domain` no longer keeps `App\DomainEvents`.

### Added

- `CompositeFilter::any()` and `CompositeFilter::all()` are back, as named constructors over the public constructor. 1.x code that builds composite filters runs unchanged, and call sites no longer pass a positional boolean ([#10](https://github.com/KaririCode-PHP/class-discovery/issues/10)).

### Fixed

- `NamespaceFilter` matches whole namespace segments: `App\Domain` keeps `App\Domain` and `App\Domain\Order`, and no longer `App\DomainEvents`. Leading and trailing backslashes in the prefix are ignored, so `App\Domain\` now keeps the classes declared directly in `App\Domain`. Equivalent prefixes share a cache key ([#9](https://github.com/KaririCode-PHP/class-discovery/issues/9)).

### Changed

- `composer complexity`, the secret scan in `composer security` and `composer sbom` run from KaririCode Devkit 1.3.1 (`kcode complexity`, `kcode secret:scan` with its self-test, `kcode sbom`); the copies in `tools/` are gone. `composer security` runs the secret scan, which it did not before, and the SBOM is written to `sbom.cdx.json`. CI installs kcode 1.3.1 by version and SHA-256 (ADR-010).
- SECURITY.md maps the ASVS 5.0 requirements the package helps an application meet, with the tests behind each control; the README follows the KaririCode README standard.

## [2.0.0] — 2026-11-27

A major release: it adopts kariricode/contract 2.11.0 (Spec V4.3.3 §31), and changes exception types, error codes and the names token mode records. Upgrade notes: README, "Upgrading from 1.x".

### Breaking

- **Exceptions follow the contract families (§8.4).** `DiscoveryException` is now abstract and implements `KaririCode\Contract\Exception\ExceptionInterface`; each failure is a final class implementing exactly one family. Codes move to the block allocated to this package, 8700–8799 (1000–1499 belongs to AsyncPrimitives in the ecosystem registry):

  | Before | After | Class | Family |
  |---|---|---|---|
  | 1001 | 8701 | `PathNotFoundException` | NotFound |
  | 1003 | 8702 | `SymlinkEscapeException` | Runtime |
  | 1004 | 8710 | `ScanLimitExceededException::depth()` | Runtime |
  | 1005 | 8711 | `ScanLimitExceededException::files()` | Runtime |
  | 1009 | 8720 | `CacheIntegrityException` (tampered entry) | Runtime |
  | 1009 | 8721 / 8722 | `InsecureCacheDirectoryException` (refused / cannot create) | Configuration |
  | 1010 | 8730 | `CircularDependencyException` | Runtime |
  | 1011 | 8740 | `InvalidConfigurationException` | Configuration |

  1002, 1006, 1007 and 1008 were never raised; they are retired, not reallocated. `catch (DiscoveryException)` keeps working.
- **Token mode records fully qualified names.** Attributes, parents, interfaces and traits are resolved with PHP's own rules (imports, aliases, groups, `namespace\` relative names). Filter with `Route::class`, as in reflection mode — not with the short name.
- **Scanners no longer take a `NamespaceResolver`.** It was never consulted on the token path (names come from the file's own `namespace` and imports), and threading it through implied otherwise: `new FileScanner()`, `new AttributeScanner()`, `new DirectoryScanner()`, `new ReflectionScanner()`. `ComposerNamespaceResolver` remains a standalone PSR-4 utility. `ConfiguratorBridge` drops the `composer_json` and `include_dev` options, which configured only that resolver.
- **`Contract\AttributeScanner::discover()`** is a new interface method; custom implementations must add it.
- **Runtime dependencies:** `kariricode/contract ^2.11` and `psr/clock ^1.0` (both interface-only).
- **Analyzer returns value objects (§18).** `DependencyAnalyzer::buildGraph()` returns `DependencyGraph` (`dependenciesOf()`, `contains()`); `detectCircularDependencies(DependencyGraph)` and `CircularDetector::check()` return `list<DependencyCycle>` (`path`, `chain()`).
- **`CompositeFilter::any()` and `::all()` removed** (this entry was added after the release). The constructor is public instead: `CompositeFilter::any($a, $b)` → `new CompositeFilter(false, $a, $b)`, `CompositeFilter::all($a, $b)` → `new CompositeFilter(true, $a, $b)`. The named constructors return in [Unreleased].
- **`Integration\PSR11Integration` removed** (Spec §18: a factory that only wraps `new`). Register `Provider\ClassDiscoveryServiceProvider` (contract `DI\ServiceProvider`) instead.
- **`MethodMetadata::$visibility` / `PropertyMetadata::$visibility`** are `Enum\Visibility` instead of strings; the JSON form is unchanged (`"public"`, …).
- **`Enum\ScannerType` removed** — nothing used it, and three of its cases named scanners that do not exist.
- **`ConfiguratorBridge::createScanner()`** returns `Contract\AttributeScanner` (narrower type).
- **Composer metadata:** the ARFA/ASVS declarations live in the canonical `extra.kariricode` block (`component`, `spec`, `arfa`, `asvs`, `error-code-range`).

### Security

- **File cache — object injection (CWE-502).** `unserialize()` runs with an allow-list of the result classes. A tampered entry is purged and raises `CacheIntegrityException` (8720); foreign objects are never instantiated.
- **File cache — shared temp directory (CWE-377).** The cache directory must be private: a symlinked, world-writable or foreign-owned directory is refused with `InsecureCacheDirectoryException` (8721). New directories are created `0700`, temp files come from `tempnam()`, and keys are hashed into file names, so no key can address a path outside the directory.
- **DirectoryScanner — symlink containment (CWE-22).** The check is separator-aware: `/app/src-evil` is no longer accepted as being inside `/app/src`.

### Fixed

- FileScanner lost the `implements` clause whenever `extends` preceded it.
- FileScanner scanned into the class body when `extends`/`implements` were present, leaking member modifiers (a promoted `readonly` parameter made the class `readonly`) and member attributes into class metadata.
- FileScanner captured only `A` from grouped attributes `#[A, B]`, and a `Foo::class` fetch before the declaration could hide the class.
- Cache keys hashed only filter class names: `AttributeFilter('A')` and `AttributeFilter('B')` collided in a shared cache.
- AttributeScanner: the attribute of one `scanForAttribute()` call narrowed every later call on the same instance.
- DirectoryScanner re-added its filters on every scan, drifting the cache key.
- ReflectionScanner dropped traits, and an autoload failure (`\Error`) aborted the scan instead of being reported in `getErrors()`.
- DependencyAnalyzer turned union, intersection, DNF and nullable types into bogus graph nodes (`A|B`, `?Foo`), which hid cycles.
- ComposerNamespaceResolver kept only the last directory of a PSR-4 list, preferred the first matching directory over the deepest, produced `\Foo` for the empty fallback prefix, and resolved non-`.php` files to class names.
- ConfiguratorBridge documented options that do not exist (`ttl`, `paths`).
- README: the `CompositeFilter` example passed a named argument before positional ones (a fatal error in PHP), and the cache examples used constructor parameters that do not exist (`defaultTtl`).

### Changed

- ConfiguratorBridge validates option types and raises `InvalidConfigurationException` (8740) instead of coercing (`'abc'` used to become `0`). Numeric and boolean strings are still accepted.
- The default cache directory is per user: `<sys temp>/kariricode_discovery_<uid>`.
- An interface's `extends` list now populates `interfaces` (parity with ReflectionScanner).
- Token mode flags repeated attributes through `AttributeMetadata::$isRepeated`, under any spelling of the name.
- FileScanner tokenizes with `PhpToken::tokenize()` and parses anchored on the declaration (ADR-001, addendum).
- File cache: a reflection result whose attributes hold an `instance` is recomputed instead of restored — the allow-list cannot include arbitrary attribute classes, and a half-restored instance is never served. The memory cache keeps instances as they are.
- Cache files written by earlier versions are ignored (new file naming) and rebuilt on the first scan.
- Quality tooling follows Spec V4.3.3 instead of KaririCode\Devkit (ADR-007): root-level configuration, explicit dev dependencies, `composer quality`, one CI workflow pinned by commit SHA whose release job publishes the GitHub Release of a `v*` tag after its gate passes.
- The repository moved to [KaririCode-PHP/class-discovery](https://github.com/KaririCode-PHP/class-discovery); GitHub redirects the old address.

### Added

- `AttributeScanner::discover(string $attribute, array $paths): list<string>` — the class-finder shape consumed through typed closures (KC Observability: `'discovery' => $scanner->discover(...)`).
- Token mode reads class bodies: methods, declared and promoted properties and trait uses, each with its resolved attributes — a class is found by an attribute on a method (`#[Traced]`, `#[Route]` on an action) without loading it. Declared types stay with ReflectionScanner.
- `Provider\ClassDiscoveryServiceProvider` — binds the scanners, analyzer and detector lazily in any `Contract\DI\BindableContainer`.
- PSR-20 clock for cache expiry: `MemoryCacheStrategy` and `FileCacheStrategy` take an optional `ClockInterface` (default `Cache\SystemClock`), so expiry is testable and follows the application's clock.
- A usage example in every public type (Spec §17, C4).
- Supply chain (Spec §24/§32): `composer.lock` is committed, `composer security` audits the locked set, `composer sbom` writes a CycloneDX 1.5 SBOM; `SECURITY.md` with threat model and ASVS 5.0 scope.
- Quality gate per Spec §29.1: `composer quality` runs PER-CS, PHPStan (level max), Psalm (errorLevel 1), complexity budgets, PHPUnit, Infection, the dependency audit and the SBOM.
- `phpunit.xml.dist` with Unit, Integration and Conformance suites; the Conformance suite checks the Spec §29.2 and ARFA 1.3 rules.
- Documentation: SPEC-001, ADR-001 to ADR-009, `docs/quality/QD-V433-COMPLIANCE.md`, `docs/README.md`, review log.
- Internal `TokenStream`, `ImportTable`, `ClassBodyParser`, `ScanCacheKey` and `CycleSearch` (`@internal`, not part of the public API).

### Decided

- Metadata DPOs do not declare `SerializableData` (ADR-008): pure-enum arguments and attribute instances have no JSON form, and normalizing them would destroy resolved values.
- Readonly promoted constructors are exempt from the four-parameter budget, visibly (ADR-009; proposed as a §13 erratum).
- Error-code block 8700–8799 is final.

### Removed

- `Integration\PSR11Integration` and `Enum\ScannerType` (see Breaking).
- `devkit.php`, the `kcode` Composer scripts, and the `code-quality.yml` / `release.yml` workflows (merged into `ci.yml`).

### Tooling

- The toolchain comes from KaririCode Devkit, pinned in `devkit.php`, and runs the root configs (ADR-010); `require-dev` is gone. `composer.lock` is committed and holds the runtime only (kariricode/contract 2.12.0, psr/clock 1.0.0), and `composer security` also audits the toolchain. CI installs kcode 1.2.1 by version and SHA-256.

## [1.1.0] — 2026-03-04

### Added

- `AttributeMetadata::$instance`: ReflectionScanner stores the instantiated attribute object.

### Changed

- PHPStan level 9 without a baseline (five inline suppressions).
- CI adjusted to PHPUnit 12 coverage warnings and the Devkit-generated configuration.

## [1.0.0] — 2026-03-03

### Added

- First release: token-based `FileScanner`, `AttributeScanner`, `DirectoryScanner` and `ReflectionScanner`; PSR-4 `ComposerNamespaceResolver`; attribute, interface, namespace, structural and composite filters; memory, file and chain caches with a PSR-16 bridge; dependency graph and circular-dependency detection; immutable result objects (ARFA 1.3).

[Unreleased]: https://github.com/KaririCode-PHP/class-discovery/compare/v3.4.0...HEAD
[3.4.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v3.3.0...v3.4.0
[3.3.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v3.2.1...v3.3.0
[3.2.1]: https://github.com/KaririCode-PHP/class-discovery/compare/v3.2.0...v3.2.1
[3.2.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v3.1.0...v3.2.0
[3.1.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v2.1.1...v3.0.0
[2.1.1]: https://github.com/KaririCode-PHP/class-discovery/compare/v2.1.0...v2.1.1
[2.1.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v1.1.0...v2.0.0
[1.1.0]: https://github.com/KaririCode-PHP/class-discovery/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/KaririCode-PHP/class-discovery/releases/tag/v1.0.0
