# SPEC-001: KaririCode\ClassDiscovery Component Specification

**Version:** 3.4.0
**Status:** Active
**Date:** 2026-02-28
**Authors:** Walmir Silva <walmir.silva@kariricode.org>
**ARFA:** 1.3 / Code Quality Directive V4.0

---

## §1 — Purpose

ClassDiscovery provides automated PHP class, interface, enum, and trait discovery with attribute scanning, namespace resolution, dependency analysis, and caching. It serves as the foundation for attribute-driven bootstrapping across the KaririCode ecosystem.

## §2 — Requirements

| ID | Requirement | Priority |
|---|---|---|
| REQ-01 | Discover classes from filesystem paths without class loading | P0 |
| REQ-02 | Discover PHP 8+ attributes at class, method, property, parameter, and constant level | P0 |
| REQ-03 | Resolve FQCNs from file paths using PSR-4 conventions | P0 |
| REQ-04 | Filter results by attribute, interface, namespace, and structural characteristics | P0 |
| REQ-05 | Cache discovery results with configurable strategy | P1 |
| REQ-06 | Detect circular dependencies in discovered class graphs | P1 |
| REQ-07 | Integrate with PSR-16 cache, kariricode/contract containers (`DI\ServiceProvider`), and KaririCode Configurator | P2 |
| REQ-08 | Zero external dependencies (PHP 8.4+ stdlib only) | P0 |
| REQ-09 | Immutable result objects (ARFA 1.3 P1) | P0 |
| REQ-10 | Security: no code execution, path traversal prevention, symlink containment | P0 |
| REQ-11 | List the classes that implement each interface, without loading the scanned classes | P1 |
| REQ-12 | The same files give the same result on every machine, and nothing the scan leaves out is silent | P0 |

## §3 — Architecture

### §3.1 Module Structure

```
src/
├── Contract/           7 interfaces (ISP)
│   ├── Scanner             Core scan contract
│   ├── AttributeScanner    Attribute-specialized extension
│   ├── DirectoryScanner    Depth/pattern/symlink-constrained extension
│   ├── DiscoveryResult     Immutable result container
│   ├── ClassFilter         Filter predicate
│   ├── CacheStrategy       Cache abstraction
│   └── NamespaceResolver   PSR-4 FQCN resolution
├── Core/
│   ├── Scanner/        5 implementations
│   │   ├── FileScanner          Token-based core engine (final)
│   │   ├── AttributeScanner     Composes FileScanner + attribute filtering
│   │   ├── DirectoryScanner     Composes FileScanner + traversal constraints
│   │   ├── ReflectionScanner    Runtime reflection (requires class loading)
│   │   ├── ComposerNamespaceResolver  PSR-4 resolution from composer.json
│   │   ├── TokenStream          Token ids and navigation; extractors return the last consumed index (@internal)
│   │   ├── ImportTable          PHP class-name resolution for token mode (@internal)
│   │   ├── ClassBodyParser      Members and their attributes from tokens (@internal)
│   │   └── ScanCacheKey         Configuration-sensitive cache key (@internal)
│   ├── Result/         5 readonly DPOs
│   │   ├── DiscoveryResult  Immutable scan result container
│   │   ├── ClassMetadata   Per-class metadata snapshot
│   │   ├── MethodMetadata  Per-method metadata snapshot
│   │   ├── PropertyMetadata  Per-property metadata snapshot
│   │   └── AttributeMetadata  Per-attribute metadata snapshot; `instance` in reflection mode
│   ├── Filter/         5 filters
│   │   ├── AttributeFilter  Filter by attribute presence (OR)
│   │   ├── InterfaceFilter  Filter by interface implementation
│   │   ├── NamespaceFilter  Filter by namespace, whole segments
│   │   ├── StructuralFilter  Filter by class modifiers (final, abstract, readonly, etc.)
│   │   ├── CompositeFilter  Combine filters with AND/OR logic
│   │   └── SourceFilter     A filter that can refuse a file by its text (@internal)
│   ├── Cache/          3 strategies
│   │   ├── MemoryCacheStrategy  Request-scoped (dev/test)
│   │   ├── FileCacheStrategy   Disk-based with atomic writes (production)
│   │   └── ChainCacheStrategy  Multi-tier with promotion (L1→L2)
│   └── Analyzer/       3 analyzers
│       ├── DependencyAnalyzer  Builds the dependency graph (stateless)
│       ├── DependencyGraph     Value object: FQCN → dependencies
│       ├── DependencyCycle     Value object: one cycle, chain() for messages
│       ├── CycleSearch         One DFS run's state (@internal)
│       ├── CircularDetector    Cycle detection with reporting
│       └── ImplementationIndex  Value object: interface → classes that implement it
├── Provider/
│   └── ClassDiscoveryServiceProvider  contract DI\ServiceProvider; lazy bindings
├── Integration/        3 bridges
│   ├── CacheBridge             PSR-16 adapter
│   └── ConfiguratorBridge      KaririCode\Configurator adapter
├── Enum/               2 enums
│   ├── AttributeTarget         Backed (int) — maps Attribute::TARGET_*
│   └── Visibility             Backed by the keyword: JSON form of the DPOs (E-001)
└── Exception/          1 exception class
    ├── DiscoveryException      abstract; implements Contract\Exception\ExceptionInterface
    └── 7  final exceptions      the family of who fixes it; codes 8701–8740
```

### §3.2 Composition Graph

All scanner variants compose `FileScanner` (ADR-005):

```
FileScanner (final, token-based core engine)
  ├── AttributeScanner    (composes: adds attribute-specific filtering)
  ├── DirectoryScanner    (composes: adds depth/pattern/symlink constraints)
  └── ReflectionScanner   (composes: adds runtime reflection metadata)
```

### §3.3 Data Flow

```
Paths → Scanner.scan() → collectPhpFiles() → text (SourceFilter) → PhpToken::tokenize()
  → ClassMetadata → passesFilters() → DiscoveryResult (immutable)
  → CacheStrategy.set()
```

What a scan leaves out goes to `DiscoveryResult::getErrors()`, with the reason, and the scan goes on: by file path, a file over `maxFileSize`, one that cannot be read, or one whose metadata made a filter throw (token mode); by class name, in reflection mode, a type that raises an `\Error` while it loads or that the autoloader does not find. No entry repeats the content of a file. The cached result keeps its errors.

The classes and the errors of a result are in name order, whatever the order in which the file system gives its entries. When two files declare the same class, the result keeps the one whose path sorts first and names the other in `getErrors()`; the same file reached through two paths is read as one (4.0.0).

`ImplementationIndex::of()` turns a result into the list of classes that implement each interface (ADR-014). It follows parents and extended interfaces through the metadata; a type that the result does not hold is asked to PHP, which loads it, and one that the autoloader does not find adds its own name only. Interfaces, abstract classes, traits and enums are never implementations.

## §4 — Scanner Strategies

| Scanner | Mechanism | Class Loading | Use Case |
|---|---|---|---|
| FileScanner | `PhpToken::tokenize()`, declaration-anchored | Never | General class listing |
| FileScanner(members: false) | The same, up to the `{` of the body | Never | Names, hierarchy and class attributes |
| AttributeScanner | FileScanner + per-call attribute filter | Never | Attribute discovery |
| DirectoryScanner | Constrained traversal + FileScanner | Never | Depth/pattern/symlink-bounded scans |
| ReflectionScanner | FileScanner inventory + `ReflectionClass` | Required (executes files) | Resolved names and attribute arguments |

A file is read only as far as the request needs (ADR-013). `AttributeFilter`, `InterfaceFilter` and `CompositeFilter` refuse a file whose text does not name what they look for, before it is tokenized. With `members: false` a file is read up to the body of its type, and whole when its text does not tell where the body opens.

**Measured** on the 1,000 generated classes of the instruction lane (PHP 8.4.28 CLI, no OPcache, fastest of 15 runs, 2-core VM; reproduce with any corpus before relying on absolute values):

| Scanner | Before ADR-013 | Cold | Warm (MemoryCacheStrategy hit) |
|---|---|---|---|
| FileScanner | 58.6 ms | 47.4 ms | < 0.1 ms |
| FileScanner(members: false) | — | 18.1 ms | < 0.1 ms |
| AttributeScanner, every class has the attribute | 61.1 ms | 48.7 ms | < 0.1 ms |
| AttributeScanner, no class has it | 62.0 ms | 4.4 ms | < 0.1 ms |
| DirectoryScanner | 70.5 ms | 47.1 ms | < 0.1 ms |
| ReflectionScanner, classes already loaded | 73.7 ms | 29.8 ms | < 0.1 ms |

`benchmarks/competition` compares the scans with five other packages; its README has the results and the protocol.

Both modes record **fully qualified names**. Token mode resolves them with PHP's compile-time rules (`ImportTable`: imports, aliases, groups, relative names; no global fallback for classes) and reads class bodies (`ClassBodyParser`: methods, declared and promoted properties, trait uses, each with resolved attributes) — but no declared types. Reflection mode adds types and resolved attribute arguments.

The metadata maps attributes by name, so a repeated attribute has one entry, the last application; `AttributeMetadata::occurrences()` lists every application in source order, in both modes (3.3.0).

## §5 — Security Model

| Threat | Mitigation | Implementation |
|---|---|---|
| Code execution | Token-only parsing | FileScanner/AttributeScanner/DirectoryScanner never `require`; ReflectionScanner autoloads — trusted code only |
| Path traversal | `realpath()` resolution | Every scan path resolved before processing |
| Symlink escape (CWE-22) | Separator-aware containment, fail closed | Followed links must resolve to the root or below `root/`; `/app/src-evil` is outside `/app/src` → 8702 |
| Resource exhaustion | Bounded work | `maxFileSize` (10 MB, inclusive; a larger file is skipped and reported in `getErrors()`), `maxFiles` (10k, inclusive), `maxDepth` (10, min 1) |
| Cache object injection (CWE-502) | `unserialize()` allow-list | Only result classes are restored; foreign objects never instantiate → purge + 8720. An entry whose attribute `instance` (or an object inside its arguments) would come back incomplete is a miss, never served |
| Cache tampering / shared temp (CWE-377) | Private directory, fail closed | Refuses symlinked, group-writable, world-writable or foreign-owned directories (8721) or uncreatable ones (8722); creates 0700; temp files via `tempnam()` |
| Cache key traversal | Hashed file names | `discovery_<xxh128(key)>.cache` — no key reaches outside the directory |
| Cache cross-talk | Configuration-sensitive keys | `ScanCacheKey`: scanner and its limits + realpath'd paths + each filter's serialized state |
| Misconfiguration | Fail fast | A wrong option type, `null` included, raises 8740 instead of becoming 0/false; numeric strings and boolean words are read as numbers and booleans |

**ASVS level:** 1 (ASVS 5.0, declared in `composer.json` `extra.kariricode.asvs`). The component has no network, authentication or session surface; the controls above cover file handling and deserialization.

## §6 — Error Codes

Block allocated in the ecosystem registry: **8700–8799** (`extra.kariricode.error-code-range`). Every failure extends the abstract `DiscoveryException` (`implements Contract\Exception\ExceptionInterface`) and implements exactly one contract family (Spec §8.4); the conformance suite enforces family, finality, uniqueness and range.

| Code | Exception (factory) | Family | Meaning |
|---|---|---|---|
| 8701 | `PathNotFoundException::at()` | Configuration (NotFound until 4.0.0) | Scan path does not exist; `$path` |
| 8702 | `SymlinkEscapeException::outside()` | Configuration (Runtime until 4.0.0) | Followed symlink resolves outside the scan root; `$link`, `$target`, `$root` |
| 8710 | `ScanLimitExceededException::depth()` | Configuration (Runtime until 4.0.0) | Directory nesting exceeds the limit; `$reached`, `$limit` |
| 8711 | `ScanLimitExceededException::files()` | Configuration (Runtime until 4.0.0) | File count exceeds the limit; `$reached`, `$limit` |
| 8720 | `CacheIntegrityException::notAResult()` | Runtime | Cache entry decoded to a foreign type (purged first); `$key` |
| 8721 | `InsecureCacheDirectoryException::symbolicLink()`, `::permissionsUnreadable()`, `::worldWritable()`, `::groupWritable()`, `::ownedByAnotherUser()` | Configuration | Cache directory is a symlink, has unreadable permissions, is group-writable or world-writable, or is foreign-owned; `$directory` |
| 8722 | `InsecureCacheDirectoryException::uncreatable()` | Configuration | Cache directory cannot be created; `$directory` |
| 8730 | `CircularDependencyException::among()` | Configuration (Runtime until 4.0.0) | Circular dependency in the class graph; `$cycles` |
| 8740 | `InvalidConfigurationException::notAnArray()`, `::notAnInteger()`, `::notABoolean()`, `::notAString()`, `::notADependencyAnalyzer()` | Configuration | Option, or container entry, of the wrong type; `$option` |

Every failure states its rule in a fixed text and keeps what a handler needs
in a typed property; no text repeats a rejected path or value (Specification
4.8.1 §8.4, E-047). `CacheIntegrityException::tampered()`,
`InsecureCacheDirectoryException::because()`, `InvalidConfigurationException::option()`
and `CircularDependencyException::chain()` are deprecated since 3.1.0 and
removed in 4.0.0, which also makes the constructors private and gives 8710,
8711 and 8721, 8722 their own classes (ADR-011).

Codes 1001–1011 of 1.x map as listed in the CHANGELOG; 1002, 1006, 1007 and 1008 were never raised and are retired.

## §7 — ARFA 1.3 Compliance Matrix

| Principle/Errata | Requirement | Implementation | Verified by |
|---|---|---|---|
| P1 Immutable State | Result objects immutable | All 5 Result classes `final readonly`; `filter()`/`merge()` return new instances | `Conformance/ArfaComplianceTest` |
| P4 Protocol Agnostic | No HTTP/CLI coupling | Zero framework coupling; works in any SAPI | review |
| P5 Continuous Observability | Scan metrics | `scanDuration` on `DiscoveryResult`; per-file error collection | Integration suites |
| E-001 | No serialization shims | Public readonly properties + native `json_encode()`; `SerializableData` deliberately not declared (ADR-008: pure-enum arguments have no JSON form) | `ArfaComplianceTest`, `SpecConformanceTest` |
| E-002 | No property hooks on readonly | Zero occurrences | `ArfaComplianceTest` |
| E-003 | Backed enum only for external contracts | `AttributeTarget: int` mirrors `Attribute::TARGET_*` (ADR-004); `Visibility: string` is the JSON form of the DPOs (E-001) | `SpecConformanceTest` |
| E-004 | Named constructors allowed | `PathNotFoundException::at()` and the other family factories, `ScanCacheKey::of()` | review |
| E-005 | Documentation quality | Substance over volume | review |
| E-006 | Score from automated checks | §10 gate, all measured | `composer quality` |
| E-007 | Hooks only for computed/validation | No hooks | `ArfaComplianceTest` |
| E-008 | Type taxonomy | Results are readonly DPOs; `CycleSearch` is internal algorithm state | review |
| E-009 | Conformance level declared | Level 1 (Structural) — `extra.arfa.level` | `SpecConformanceTest` |
| E-010 | Canonical version | ARFA 1.3 | `SpecConformanceTest` |
| E-011, E-012 | PayloadState / AdaptiveContext | Not applicable (not used) | — |

## §8 — Ecosystem Integration

| Consumer Component | Discovered Attributes | Discovery Method |
|---|---|---|
| KaririCode\Console | `#[AsCommand]` | a callable that returns class names |
| KaririCode\DI | `#[Singleton]`, `#[Scoped]`, `#[Transient]`, `#[Tagged]`, `#[Lazy]`, `#[Decorator]` | `scanForAttributes()` |
| KaririCode\EventDispatcher | `#[EventListener]`, `#[OnEvent]` | a list of class names |
| KaririCode\Observability | `#[Traced]` (on methods) | `discover(...)` as a typed closure |

## §9 — Configuration (via ConfiguratorBridge)

Values are validated, not coerced: a wrong type raises `InvalidConfigurationException` (8740). Integers accept numeric strings and booleans accept `"true"`/`"false"`/`"1"`/`"0"`, so environment-sourced values work unchanged. Absent keys take their defaults; explicit `null` is not an allowed value for any of these keys, including the cache directory when caching is disabled.

| Key | Type | Default | Description |
|---|---|---|---|
| `max_file_size` | int | `10485760` | Max file size in bytes (inclusive) |
| `max_files` | int | `10000` | Max files per scan (inclusive) |
| `cache.enabled` | bool | `true` | Memory (L1) → File (L2) cache |
| `cache.dir` | string | `<sys temp>/kariricode_discovery_<uid>` | Per-user default; must be private (§5) |

## §10 — Quality Gate (Spec §29.1)

CI (`.github/workflows/ci.yml`) runs the gate and decides it (E-006). These commands give the figures; the measured results of each release are in its [quality record](../quality/).

| Check | Command | Threshold |
|---|---|---|
| Unit + Integration + Conformance | `composer test` | every test passes |
| Static analysis | `composer phpstan` | level max, 0 errors, no suppressions |
| Type coverage | `composer psalm` | errorLevel 1, 0 errors |
| Code style | `composer cs-check` | PER Coding Style, clean |
| Complexity (§13) | `composer phpstan` + `composer complexity` | cognitive ≤ 15, cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4 (readonly DPO constructors exempt, ADR-009) |
| Mutation | `composer infection` | MSI ≥ 80 % |
| Line coverage | `kcode test --coverage` | read in the report |
| Security | `composer security` | no advisories, no secrets, the `fail-closed` group passes |
