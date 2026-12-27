# KaririCode Class Discovery

[![CI](https://github.com/KaririCode-PHP/class-discovery/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/class-discovery/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/class-discovery)](https://packagist.org/packages/kariricode/class-discovery)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Finds the classes of a code base, with attribute scanning, caching and dependency analysis.

Controllers, services and event listeners are found from the tokens of the
source files, without loading a single class, and the results go to a multi-tier
cache.

## Contents

- [Overview](#overview)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Real-world use cases](#real-world-use-cases)
- [Scanner comparison](#scanner-comparison)
- [Filters](#filters)
- [Caching](#caching)
- [Container registration](#container-registration)
- [Limits](#limits)
- [Architecture](#architecture)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Upgrading](#upgrading)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

### The problem

Modern PHP applications rely on convention over configuration — routes registered from `#[Route]`, services injected from `#[Service]`, listeners wired from `#[EventListener]`. Without a discovery engine, teams end up writing this manually:

```php
// illustrative — Router is a class of your application
// routes.php — manually maintained, drifts over time
Router::get('/users', [UserController::class, 'index']);
Router::post('/users', [UserController::class, 'store']);
Router::get('/products', [ProductController::class, 'index']);
// ... 300 more lines
```

And for services:

```php
// illustrative — $container comes from your application or an earlier example
// bootstrap.php — duplicated, error-prone
$container->bind(MailerService::class, MailerService::class);
$container->bind(PaymentService::class, PaymentService::class);
// ... one entry per class forever
```

### The solution

```bash
composer require kariricode/class-discovery
```

```php
// illustrative — reads files or directories of your application
use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner;

// FQCNs of every class carrying #[Route] — on the class or on any action — without loading them
$controllers = new AttributeScanner()->discover(Route::class, ['src/Controller']);
```

One scan replaces hundreds of manual registrations. Results are **immutable** and **cacheable**: about 23 ms per 1,000 classes cold, and under 0.1 ms from the memory cache ([measured](docs/spec/SPEC-001-component-specification.md#4--scanner-strategies)).

## Requirements

| Requirement | Version |
|---|---|
| PHP | 8.4 or higher |
| Composer | 2.x |
| `kariricode/contract` | ^2.11 (interfaces only) |
| `psr/clock` | ^1.0 (interfaces only) |

## Installation

```bash
composer require kariricode/class-discovery
```

**Optional integrations:**

```bash
composer require kariricode/cache                   # PSR-16 cache backend
composer require kariricode/configurator            # Environment-aware configuration
composer require kariricode/dependency-injection    # Container for ClassDiscoveryServiceProvider
```

## Usage

### Discover all classes

After installing the package, save this example as `discover.php` in the Composer project root and run `php -d zend.assertions=1 -d assert.exception=1 discover.php`. It creates an isolated source file, discovers a class without loading it, verifies the metadata, and removes the temporary file. The expected output is `App\Http\OrderController`.

```php
<?php

declare(strict_types=1);

use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

require_once 'vendor/autoload.php';

$directory = sys_get_temp_dir() . '/class-discovery-' . bin2hex(random_bytes(8));
mkdir($directory, 0700);
$file = $directory . '/OrderController.php';

try {
    file_put_contents($file, '<?php namespace App\\Http; final class OrderController {}');
    $result = new FileScanner()->scan([$directory]);
    $metadata = $result->getClass('App\\Http\\OrderController');

    assert($metadata !== null && $metadata->isFinal);
    assert(count($result) === 1);
    assert(!class_exists('App\\Http\\OrderController', false));
    echo $metadata->name . PHP_EOL;
} finally {
    unlink($file);
    rmdir($directory);
}
```

When the methods and properties do not matter, `members: false` reads each
file up to the body of its type. The name, the parent, the interfaces, the
modifiers and the class attributes are the same; `methods`, `properties` and
`traits` stay empty:

```php
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

$names = array_keys(new FileScanner(members: false)->scan(['src/'])->getClasses());
```

### Filter by attribute

```php
// illustrative — reads files or directories of your application
use KaririCode\ClassDiscovery\Core\Filter\AttributeFilter;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

$scanner = new FileScanner();
$scanner->addFilter(new AttributeFilter(Route::class)); // class, method or property attribute
$result = $scanner->scan(['src/Controller']);
```

### Enable caching

```php
// illustrative — $scanner comes from your application or an earlier example
use KaririCode\ClassDiscovery\Core\Cache\{ChainCacheStrategy, FileCacheStrategy, MemoryCacheStrategy};

$scanner->setCacheStrategy(new ChainCacheStrategy(
    new MemoryCacheStrategy(),
    new FileCacheStrategy('/var/cache/discovery'),
));

$result = $scanner->scan(['src/']); // later identical scans are served from the cache
```

### Token mode and reflection mode

Both modes report **fully qualified names** — `use` imports, aliases and groups are resolved the way PHP resolves them.

| | Token mode (`FileScanner`, `AttributeScanner`, `DirectoryScanner`) | Reflection mode (`ReflectionScanner`) |
|---|---|---|
| Loads the scanned code | Never | Yes, through the autoloader — trusted code only |
| Classes, parents, interfaces, traits | Yes | Yes (inherited interfaces too) |
| Methods, properties and their attributes | Yes | Yes |
| Every application of a repeated attribute, through `occurrences()` | Yes | Yes |
| Declared types | No | Yes |
| Attribute arguments / `instance` | No | Yes |

Discover with token mode; read attribute values with reflection mode.

## Real-world use cases

### HTTP Router — auto-register controllers from `#[Route]`

```php
// illustrative — reads files or directories of your application
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class Route
{
    public function __construct(
        public string $path,
        public string $method = 'GET',
    ) {}
}

use KaririCode\ClassDiscovery\Core\Filter\AttributeFilter;
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;

// Reflection mode builds each #[Route] — path and method included
$scanner = new ReflectionScanner();
$scanner->addFilter(new AttributeFilter(Route::class));

foreach ($scanner->scan(['src/Controller']) as $fqcn => $metadata) {
    foreach ($metadata->methods as $action => $method) {
        $route = $method->getAttribute(Route::class)?->instance;

        if ($route instanceof Route) {
            $router->add($route->method, $route->path, [$fqcn, $action]);
        }
    }
}
```

---

### DI Container — auto-register services from `#[Service]`

```php
// illustrative — $cache comes from your application or an earlier example
use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner;

$scanner = new AttributeScanner();
$scanner->setCacheStrategy($cache);

foreach ($scanner->discover(Service::class, ['src/Service', 'src/Repository']) as $fqcn) {
    $container->bind($fqcn, $fqcn, singleton: true); // zero manual registration
}
```

---

### Event Dispatcher — auto-wire listeners from `#[EventListener]`

```php
// illustrative — reads files or directories of your application
use KaririCode\ClassDiscovery\Core\Filter\AttributeFilter;
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;

// ReflectionScanner instantiates the attribute: its constructor values are on ->instance
$scanner = new ReflectionScanner();
$scanner->addFilter(new AttributeFilter(EventListener::class));

foreach ($scanner->scan(['src/Listener']) as $fqcn => $metadata) {
    $listener = $metadata->getAttribute(EventListener::class)?->instance;

    if ($listener instanceof EventListener) {
        $dispatcher->listen(
            event: $listener->event,
            listener: $fqcn,
            priority: $listener->priority,
        );
    }
}
```

---

### Plugin System — discover extensions by interface

```php
// illustrative — reads files or directories of your application
use KaririCode\ClassDiscovery\Core\Filter\InterfaceFilter;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

$scanner = new FileScanner();
$scanner->addFilter(new InterfaceFilter(PaymentGateway::class)); // declared directly by the class

foreach ($scanner->scan(['plugins/']) as $fqcn => $metadata) {
    $registry->register(new $fqcn());
}
```

---

### Refactoring Guard — detect circular dependencies

```php
use KaririCode\ClassDiscovery\Core\Analyzer\{CircularDetector, DependencyAnalyzer};
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;

$result = new ReflectionScanner()->scan(['src/']); // constructor types come from reflection

$detector = new CircularDetector(new DependencyAnalyzer());

foreach ($detector->check($result) as $cycle) {
    echo $cycle->chain(), "\n"; // App\A → App\B → App\C → App\A
}

// In CI: fail the build instead
new CircularDetector(new DependencyAnalyzer(), throwOnDetection: true)->check($result); // CircularDependencyException (8730)
```

---

### Console — auto-register commands from `#[Command]`

```php
// illustrative — reads files or directories of your application
use KaririCode\ClassDiscovery\Core\Filter\{AttributeFilter, NamespaceFilter};
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

$scanner = new FileScanner();
$scanner->addFilter(new AttributeFilter(Command::class));
$scanner->addFilter(new NamespaceFilter('App\\Console\\Command')); // filters combine with AND

foreach ($scanner->scan(['src/Console']) as $fqcn => $metadata) {
    $application->add(new $fqcn());
}
```

## Scanner comparison

| Scanner | Parser | Loads Classes | 1,000 classes, cold* | Best For |
|---|---|---|---|---|
| `FileScanner` | `PhpToken::tokenize()` | ❌ Never | ~47 ms | General listing, members and attributes |
| `FileScanner(members: false)` | The same, up to the body | ❌ Never | ~18 ms | Names, hierarchy and class attributes |
| `AttributeScanner` | FileScanner + per-call filter | ❌ Never | ~4 ms when none match, ~49 ms when all do | Attribute-driven discovery, `discover()` |
| `DirectoryScanner` | FileScanner + constraints | ❌ Never | ~47 ms | Depth/pattern/symlink-bounded scans |
| `ReflectionScanner` | `ReflectionClass` | ✅ Required | ~30 ms once loaded | Types, attribute arguments and instances |

\*Fastest of 15 runs on generated classes, PHP 8.4.28 CLI without OPcache, 2-core VM ([SPEC-001 §4](docs/spec/SPEC-001-component-specification.md#4--scanner-strategies)). A memory-cache hit returns in under 0.1 ms. Measure on your own codebase before relying on absolute values. Over the 426 files of six packages, finding every type takes 7.9 ms, against 14.3 in Composer's class-map-generator, 33.5 in Classy, 34.2 in Nette RobotLoader, 38.0 in League ConstructFinder and 84.6 in Spatie's StructureDiscoverer; finding an attribute takes 2.9 ms against Spatie's 72.1 ([benchmarks/competition](benchmarks/competition/README.md)). `composer perf-cachegrind` (kcode perf:cachegrind, where Valgrind is installed) counts the instructions of one cold `FileScanner` scan of 1,000 generated classes in [tools/quality/devkit-instructions.php](tools/quality/devkit-instructions.php), with OPcache and without the JIT, and fails when they grow more than 1% over the baseline committed in [tools/quality/devkit-instructions.json](tools/quality/devkit-instructions.json) ([ADR-012](docs/adr/ADR-012-a-generated-corpus-for-the-instruction-lane.md)).

## Filters

```php
// illustrative — $scanner comes from your application or an earlier example
use KaririCode\ClassDiscovery\Core\Filter\{
    AttributeFilter,
    CompositeFilter,
    InterfaceFilter,
    NamespaceFilter,
    StructuralFilter,
};

// By attribute (OR — multiple attribute classes)
$scanner->addFilter(new AttributeFilter(Route::class, Command::class));

// By implemented interface
$scanner->addFilter(new InterfaceFilter(Handler::class));

// By namespace: App\Handler and its sub-namespaces, not App\HandlerSupport
$scanner->addFilter(new NamespaceFilter('App\\Handler'));

// By structural characteristics
$scanner->addFilter(new StructuralFilter(isFinal: true, isReadonly: true));

// OR-logic composite (attribute OR interface); CompositeFilter::all() is AND
$scanner->addFilter(CompositeFilter::any(
    new AttributeFilter(Route::class),
    new InterfaceFilter(Controller::class),
));
```

Filters added with `addFilter()` combine with AND.

## Caching

```php
// illustrative — a fragment that needs the surrounding application
use KaririCode\ClassDiscovery\Core\Cache\FileCacheStrategy;
use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;

use KaririCode\ClassDiscovery\Core\Cache\{
    ChainCacheStrategy,     // L1 → L2 chain with automatic promotion
    FileCacheStrategy,      // Atomic writes, private directory, allow-listed unserialize()
    MemoryCacheStrategy,    // In-process, process lifetime
};

// Multi-tier: Memory (L1) → File (L2)
$scanner->setCacheStrategy(new ChainCacheStrategy(
    new MemoryCacheStrategy(),
    new FileCacheStrategy('/var/cache/discovery'), // refused (8721) if not private
));
```

- Entries expire after one hour by default (`CacheStrategy::set(..., ttl: 3600)`; `0` never expires). Both caches take an optional PSR-20 clock, so expiry follows your application's clock.
- The file cache restores only result objects. An entry that would come back incomplete — an attribute `instance`, or an object inside its arguments — is a miss and gets recomputed, never served half-restored.
- `CacheBridge` adapts any PSR-16 cache.

## Container registration

```php
// illustrative — $container comes from your application or an earlier example
use KaririCode\ClassDiscovery\Contract\AttributeScanner;
use KaririCode\ClassDiscovery\Provider\ClassDiscoveryServiceProvider;

$container->addProvider(new ClassDiscoveryServiceProvider([
    'max_files' => 5000,
    'cache' => ['dir' => '/var/cache/discovery'],
]));
$container->boot();

$controllers = $container->get(AttributeScanner::class)->discover(Route::class, ['src/']);
```

The provider implements `KaririCode\Contract\DI\ServiceProvider`, so it works with any `BindableContainer`. It binds `Contract\Scanner`, `Contract\AttributeScanner`, `ReflectionScanner`, `DependencyAnalyzer` and `CircularDetector`, lazily.

kariricode/framework 6.1 boots `ClassDiscoveryServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Limits

- `FileScanner` reads tokens and never loads code, so it cannot resolve what only runtime knows; `ReflectionScanner` loads and runs every scanned file, so do not point it at code with missing dependencies or side effects ([ADR-001](docs/adr/ADR-001-token-based-scanning.md)).
- Results are built once and are immutable: a scan cannot be extended incrementally ([ADR-003](docs/adr/ADR-003-immutable-discovery-results.md)).
- The file cache requires a user-owned directory that is not a symlink and is not group- or world-writable. It restores only the result classes and enums; cyclic attribute arguments and unsupported objects within them cause a cache miss, so that scan runs again ([ADR-006](docs/adr/ADR-006-multi-tier-cache-strategy.md)).
- A PSR-16 cache needs `CacheBridge` and `psr/simple-cache`; there are no adapters for other backends ([ADR-002](docs/adr/ADR-002-zero-external-dependencies.md)).
- Windows paths are normalized but no Windows runner tests them ([QD-V433-COMPLIANCE](docs/quality/QD-V433-COMPLIANCE.md)).

## Architecture

### Component layout

```
src/
├── Contract/      7 interfaces (ISP-compliant)
├── Core/
│   ├── Scanner/   4 scanners · PSR-4 resolver · token engine (TokenStream, ImportTable, ClassBodyParser)
│   ├── Result/    5 final readonly DPOs (ARFA 1.3 P1)
│   ├── Filter/    5 composable predicates (AND/OR)
│   ├── Cache/     3 cache strategies (Chain, Memory, File) · PSR-20 SystemClock
│   └── Analyzer/  graph builder · cycle search · DependencyGraph/DependencyCycle value objects
├── Integration/   PSR-16 bridge · Configurator bridge
├── Provider/      ClassDiscoveryServiceProvider (kariricode/contract)
├── Enum/          AttributeTarget (backed) · Visibility
└── Exception/     abstract DiscoveryException + 7 final exceptions (the family of who fixes it, 8701–8740)
```

### Key design decisions

| Decision | Rationale | ADR |
|---|---|---|
| Token-based parsing | Never loads or executes discovered classes | [ADR-001](docs/adr/ADR-001-token-based-scanning.md) |
| Minimal dependencies | Interfaces only: kariricode/contract and PSR-20 | [ADR-002](docs/adr/ADR-002-zero-external-dependencies.md) |
| Immutable result objects | Safe to share and cache; ARFA 1.3 P1 | [ADR-003](docs/adr/ADR-003-immutable-discovery-results.md) |
| Backed enum for attribute targets | Values mirror `Attribute::TARGET_*` | [ADR-004](docs/adr/ADR-004-backed-enum-attribute-target.md) |
| Composition over inheritance | Scanners compose `FileScanner`; no deep hierarchies | [ADR-005](docs/adr/ADR-005-composition-over-inheritance.md) |
| Multi-tier cache strategy | Memory (L1) → File (L2), integrity-checked | [ADR-006](docs/adr/ADR-006-multi-tier-cache-strategy.md) |
| Failures of Specification 4.8.1 | The family of who fixes it, fixed texts, typed data; 4.0.0 completes the shape | [ADR-011](docs/adr/ADR-011-specification-4-8-1-failures.md) |
| A generated corpus for the instruction lane | The gate follows the scanner's code, not the size of `src/` | [ADR-012](docs/adr/ADR-012-a-generated-corpus-for-the-instruction-lane.md) |
| A scan reads less of each file | A filter refuses a file by its text, and the header alone gives the names | [ADR-013](docs/adr/ADR-013-read-less-of-each-file.md) |
| Quality toolchain per Spec | Root configs, SHA-pinned CI, SBOM | [ADR-007](docs/adr/ADR-007-quality-toolchain-per-spec.md) |
| No `SerializableData` on metadata | Attribute arguments and instances have no JSON form | [ADR-008](docs/adr/ADR-008-metadata-dpos-without-serializable-data.md) |
| Parameter budget for readonly DPOs | Promoted constructors are the data shape | [ADR-009](docs/adr/ADR-009-parameter-budget-for-readonly-dpos.md) |

### Specifications

| Document | Covers |
|---|---|
| [SPEC-001](docs/spec/SPEC-001-component-specification.md) | Architecture, scanner strategies, security model, error codes, ARFA matrix, measured gate |
| [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md) | Spec 4.8.1 compliance, measured |
| [QD-V460-COMPLIANCE](docs/quality/QD-V460-COMPLIANCE.md) | Spec 4.6.0 compliance, measured |
| [QD-V433-COMPLIANCE](docs/quality/QD-V433-COMPLIANCE.md) | Spec V4.3.3 compliance status |
| [Review log](docs/TEST-REVIEW.md) | Findings, fixes and decisions, pass by pass |

## Ecosystem

| Component | Attributes Discovered |
|---|---|
| `kariricode/router` | `#[Route]`, `#[Middleware]`, `#[Guard]` |
| `kariricode/console` | `#[Command]`, `#[Argument]`, `#[Option]` |
| `kariricode/dependency-injection` | `#[Singleton]`, `#[Scoped]`, `#[Tagged]` |
| `kariricode/event-dispatcher` | `#[EventListener]`, `#[EventSubscriber]` |
| `kariricode/observability` | `#[Traced]` (through `$scanner->discover(...)`) |
| `kariricode/websocket` | `#[WebSocketRoute]`, `#[OnConnect]`, `#[OnMessage]` |
| `kariricode/i18n` | `#[TranslatableResource]` |

## Errors

Every failure extends the abstract `DiscoveryException` and implements one family of kariricode/contract (`NotFound`, `Configuration`, `Runtime`), so an HTTP edge maps it without knowing this package. Codes live in the block 8700–8799:

```php
// illustrative — $scanner comes from your application or an earlier example
use KaririCode\ClassDiscovery\Exception\DiscoveryException;

try {
    $result = $scanner->scan(['/path/that/does/not/exist']);
} catch (DiscoveryException $e) {
    match ($e->getCode()) {
        8701 => handlePathNotFound($e),
        8702 => handleSymlinkEscape($e),       // followed link resolves outside the scan root
        8710, 8711 => handleScanLimit($e),     // depth / file count
        8720 => handleCorruptedCache($e),
        8721, 8722 => handleCacheDirectory($e),
        8730 => handleCircularDependency($e),
        8740 => handleInvalidConfiguration($e),
        default => throw $e,
    };
}
```

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). The [current candidate quality record (QD-V4103)](docs/quality/QD-V4103-COMPLIANCE.md) distinguishes measured revisions, pending evidence and the existing declaration. The [4.8.1 quality record (QD-V480)](docs/quality/QD-V480-COMPLIANCE.md) is historical; earlier records remain in [docs/quality](docs/quality). The candidate is not admitted merely because its declaration is unchanged.

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | 8700–8799 |

### Project stats

| Metric | Value |
|---|---|
| PHP source files | 48 |
| Source lines | 3,957 |
| Runtime dependencies | 2, interfaces only (kariricode/contract, psr/clock) |
| Filter types | 5 (Attribute, Interface, Namespace, Structural, Composite) |
| Scanner strategies | 4 (File, Attribute, Directory, Reflection) |
| Cache strategies | 3 (Memory, File, Chain) + PSR-16 bridge |
| PHP version | 8.4+ |
| ARFA compliance | 1.3 (level 1) · Spec 4.8.1 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 40 public types tagged `@api` are covered: within a major version, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification §32.3). The 6 types tagged `@internal` are implementation: other packages do not use them, and they may change in any release. Message texts, performance and cache or serialized formats are not part of the promise. The next minor candidate adds `InsecureCacheDirectoryException::groupWritable()` and rejects group-writable cache directories under existing code 8721. Configure a user-owned cache directory with private write permissions before upgrading.

## Upgrading

2.0.0 is a major release. The full list is in the [CHANGELOG](CHANGELOG.md); the changes most code meets:

- **Scanners take no resolver:** `new FileScanner(new ComposerNamespaceResolver())` → `new FileScanner()`.
- **Fully qualified names in token mode:** filter with `Route::class`, not `'Route'`.
- **Exceptions:** `DiscoveryException::pathNotFound()` and its siblings became final classes (`PathNotFoundException::at()`, …); codes moved from 1001–1011 to 8701–8740. `catch (DiscoveryException $e)` still works.
- **Container:** `PSR11Integration` → `ClassDiscoveryServiceProvider`.
- **Composite filters:** 2.0.0 lacks `CompositeFilter::any()` and `all()`; on 2.0.0 write `new CompositeFilter(false, …)` and `new CompositeFilter(true, …)`. 2.1.0 has both again.
- **Analyzer:** `buildGraph()` returns `DependencyGraph`; cycles are `DependencyCycle` objects.
- **Metadata:** `visibility` is the `Visibility` enum; `AttributeMetadata::$instance` (1.1.0) is unchanged.

2.1.0 changes one result of 2.0.0: a `NamespaceFilter` prefix keeps its own namespace and the ones below it, so `App\Domain` no longer keeps `App\DomainEvents`.

## Development

```bash
kcode init         # the toolchain pinned in devkit.php (KaririCode Devkit, ADR-010)
composer quality   # cs-check · phpstan · psalm · complexity · test · infection · security · sbom
```

| Check | Result |
|---|---|
| PHPUnit (Unit, Integration, Conformance) | 319 tests · 1,462 assertions |
| PHPStan level max | 0 errors, no suppressions |
| Psalm errorLevel 1 | 0 errors |
| PER Coding Style | clean |
| Complexity budgets (Spec §13) | pass |
| Mutation testing (Infection) | MSI 86.93 % (gate 80 %) |
| Line coverage | 97.88 % |

Measured locally for this release; CI runs the same scripts on every push and tag. `composer infection` needs a coverage driver (pcov or Xdebug).

## Documentation

- [SPEC-001: KaririCode\ClassDiscovery Component Specification](docs/spec/SPEC-001-component-specification.md)
- [Architecture decision records](docs/adr) (10)
- [QD-V480-COMPLIANCE: kariricode/class-discovery](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/class-discovery](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V4.3.3 Compliance — kariricode/class-discovery 2.1.0](docs/quality/QD-V433-COMPLIANCE.md)
- [Documentation — kariricode/class-discovery](docs/README.md)
- [ClassDiscovery V3.2 — Test Suite Deep Review](docs/TEST-REVIEW.md)

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

```bash
git clone https://github.com/KaririCode-PHP/class-discovery.git
cd class-discovery
composer install
kcode init         # install the toolchain pinned in devkit.php into .kcode/
composer quality   # must pass before opening a PR
```

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`), which runs this repository's configs. Install it once (PHP 8.4+):

```bash
curl -fsSLo kcode.phar https://github.com/KaririCode-PHP/devkit/releases/download/v1.14.0/kcode.phar
curl -fsSLo kcode.phar.sha256 https://github.com/KaririCode-PHP/devkit/releases/download/v1.14.0/kcode.phar.sha256
sha256sum -c kcode.phar.sha256 && sudo install -m 0755 kcode.phar /usr/local/bin/kcode
```

CI runs the same gate on every push and pull request; dependency changes in a PR also go through GitHub's dependency review. Security reports: see [SECURITY.md](SECURITY.md).

Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/class-discovery/issues).

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
