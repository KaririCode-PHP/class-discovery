# KaririCode Class Discovery

[![CI](https://github.com/KaririCode-PHP/class-discovery/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/class-discovery/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/class-discovery)](https://packagist.org/packages/kariricode/class-discovery)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Finds the classes of a code base, with attribute scanning, caching and dependency analysis.

Applications keep lists of their own classes by hand: routes, services,
listeners, commands. The lists drift from the code. This package scans
directories and returns the classes as data, so the registration follows the
source. With it you can build a router driven by attributes, register services
in a container, load plugins by the interface they implement, or fail a build
when constructor dependencies form a cycle.

It works in any PHP 8.4 project and needs no framework and no running service.
By default it reads source files as tokens and never loads or runs them.

## Contents

- [Overview](#overview)
- [Features](#features)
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

A scanner reads the paths you give it, filters keep the classes you want, and
the result is an immutable collection of metadata. A cache can keep that result
between requests.

| You want to | Use | See |
|---|---|---|
| List the classes of a directory | `FileScanner` | [Usage](#usage) |
| Get the names of the classes that carry an attribute | `AttributeScanner::discover()` | [DI container](#di-container--auto-register-services-from-service) |
| Read the values of an attribute, such as a path or a priority | `ReflectionScanner` | [HTTP router](#http-router--auto-register-controllers-from-route), [event dispatcher](#event-dispatcher--auto-wire-listeners-from-eventlistener) |
| Find the classes that declare an interface | `InterfaceFilter` | [Plugin system](#plugin-system--discover-extensions-by-interface) |
| Know which classes implement each interface, through parents and extended interfaces as well | `ImplementationIndex` | [Implementations of an interface](#implementations-of-an-interface) |
| Find circular constructor dependencies in CI | `CircularDetector` | [Refactoring guard](#refactoring-guard--detect-circular-dependencies) |
| Avoid scanning again on each request | a cache strategy | [Caching](#caching) |

The boundaries: this package finds and describes classes. Creating the objects,
registering the routes and clearing the cache at each deploy are the
application's work. KaririCode packages that act on the result are listed in
[Ecosystem](#ecosystem).

## Features

- **[Two ways to read code](#token-mode-and-reflection-mode).** Token mode never
  loads the scanned classes, so you can scan code that you do not want to run.
  Reflection mode loads them, and adds declared types, inherited interfaces,
  attribute arguments and attribute instances.
- **[Four scanners](#scanner-comparison).** Files and directories, attributes,
  directories with rules for depth, file pattern and symbolic links, and
  reflection. `members: false` reads only the names, the hierarchy and the class
  attributes, for the cases that need no methods or properties.
- **[Metadata](docs/spec/SPEC-001-component-specification.md).** Classes,
  interfaces, traits and enums with their file, parent, interfaces, traits,
  modifiers, methods, properties and attributes, every application of a repeated
  attribute included. Names are fully qualified.
- **[Filters](#filters).** By attribute on the class, a method or a property; by
  interface; by namespace; by modifier or kind of type. Combine them with AND or
  OR, or write your own with one method.
- **[Results](docs/adr/ADR-003-immutable-discovery-results.md).** Countable and
  iterable; filtering or merging returns a new result. The errors of the result
  name what the scan left out, such as a file over the size limit or a class
  that the autoloader does not find, and the scan goes on ([Errors](#errors)).
- **[Implementations of an interface](#implementations-of-an-interface).** An
  index of the classes that implement each interface, directly, through a parent
  or through an interface that extends it. The scanned classes are not loaded.
- **[Dependency analysis](#refactoring-guard--detect-circular-dependencies).** A
  graph from parents, interfaces, traits and constructor types, and its cycles,
  as a list or as an exception that fails a build. The constructor types need a
  result of reflection mode.
- **[Cache](#caching).** In memory, in files, or both in a chain, with a time to
  live and an optional PSR-20 clock. `CacheBridge` accepts any PSR-16 cache, for
  example [kariricode/cache](https://github.com/KaririCode-PHP/cache).
- **[Bounded scans](docs/spec/SPEC-001-component-specification.md).** Limits for
  file size, number of files and depth. `DirectoryScanner` skips symbolic links
  unless you allow them, and then refuses a link that leaves the scanned root;
  the other scanners read a linked file wherever it points.
- **[Container and configuration](#container-registration).** A service provider
  for any container of the KaririCode contract, and `ConfiguratorBridge`, which
  builds a cached scanner from an array of options, such as a section of
  [kariricode/configurator](https://github.com/KaririCode-PHP/configurator).
- **[Names from paths](docs/spec/SPEC-001-component-specification.md).**
  `ComposerNamespaceResolver` turns a file path into its class name with the
  PSR-4 mappings of `composer.json`, without reading the file.

## Requirements

| Requirement | Version |
|---|---|
| PHP | 8.4 or higher |
| Composer | 2.x |
| `kariricode/contract` | ^3.0 (interfaces only) |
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

`InterfaceFilter` keeps a class that writes the interface in its own declaration. When an
abstract class or another interface stands between the two, use the index below.

---

### Implementations of an interface

`ImplementationIndex` answers which classes implement an interface, in name order:

```php
// illustrative — reads files or directories of your application
use KaririCode\ClassDiscovery\Core\Analyzer\ImplementationIndex;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

$found = new FileScanner(members: false)->scan(['src/']);
$index = ImplementationIndex::of($found);

$index->implementationsOf(PaymentGateway::class); // ['App\Payment\AdyenGateway', 'App\Payment\StripeGateway']
$index->implementations;                          // the same for every interface
```

It reads the parents and the interfaces from the result and does not load the scanned classes. A parent or
an interface that the result does not hold, such as one of a package, is asked to PHP, which loads it.
Interfaces, abstract classes, traits and enums are never listed as implementations. Before you rely on "the
only implementation", check that `$found->hasErrors()` is false: a class that the scan left out is missing
from the index as well.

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
    new FileCacheStrategy('/var/cache/discovery'), // refused (8721) if it is not yours or others can write it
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

- A class that two files declare is kept from the file whose path sorts first, and the other file is named in `getErrors()`.
- Token mode, and `ImplementationIndex` with it, reports the interfaces that a declaration writes: `Stringable`, which PHP adds to a class with `__toString()`, only when it is written ([ADR-014](docs/adr/ADR-014-an-index-of-implementations.md)).
- A file gives one type, the first it declares. A file larger than the size limit (10 MB by default) is skipped and named in `getErrors()`.
- Token mode does not check syntax: a file with a parse error can still give a class. Reflection mode sees only what the autoloader finds; a class it cannot find is left out of the result and named in `getErrors()`.
- All scanners report unreadable directories in `getErrors()` and continue with readable siblings.
- In reflection mode, a filter that throws, or an exception thrown while a class loads, stops the scan; only a PHP `Error` is collected.
- `clearCache()` with `CacheBridge` calls `clear()` of the PSR-16 cache, which empties all of it, not only the discovery entries: give discovery a cache or a namespace of its own.
- The cache does not notice a changed file: clear it at each deploy, or use only the memory cache in development ([ADR-006](docs/adr/ADR-006-multi-tier-cache-strategy.md)).
- `FileScanner` reads tokens and never loads code, so it cannot resolve what only runtime knows; `ReflectionScanner` loads and runs every scanned file, so do not point it at code with missing dependencies or side effects ([ADR-001](docs/adr/ADR-001-token-based-scanning.md)).
- Results are built once and are immutable: a scan cannot be extended incrementally ([ADR-003](docs/adr/ADR-003-immutable-discovery-results.md)).
- The file cache requires a user-owned directory that is not a symlink and that neither its group nor everyone can write. It restores only the result classes and enums; cyclic attribute arguments and unsupported objects within them cause a cache miss, so that scan runs again ([ADR-006](docs/adr/ADR-006-multi-tier-cache-strategy.md)).
- A PSR-16 cache needs `CacheBridge` and `psr/simple-cache`; there are no adapters for other backends ([ADR-002](docs/adr/ADR-002-zero-external-dependencies.md)).
- Windows paths are normalized but no Windows runner tests them.

## Architecture

### Component layout

```text
src/
├── Contract/      7 interfaces (ISP-compliant)
├── Core/
│   ├── Scanner/   4 scanners · PSR-4 resolver · token engine (TokenStream, ImportTable, ClassBodyParser)
│   ├── Result/    5 final readonly DPOs (ARFA 1.3 P1)
│   ├── Filter/    5 composable predicates (AND/OR)
│   ├── Cache/     3 cache strategies (Chain, Memory, File) · PSR-20 SystemClock
│   └── Analyzer/  graph builder · cycle search · index of implementations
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
| An index of implementations | The package that reads the hierarchy answers who implements an interface | [ADR-014](docs/adr/ADR-014-an-index-of-implementations.md) |
| Quality toolchain per Spec | Root configs, SHA-pinned CI, SBOM | [ADR-007](docs/adr/ADR-007-quality-toolchain-per-spec.md) |
| No `SerializableData` on metadata | Attribute arguments and instances have no JSON form | [ADR-008](docs/adr/ADR-008-metadata-dpos-without-serializable-data.md) |
| Parameter budget for readonly DPOs | Promoted constructors are the data shape | [ADR-009](docs/adr/ADR-009-parameter-budget-for-readonly-dpos.md) |

### Specifications

| Document | Covers |
|---|---|
| [SPEC-001](docs/spec/SPEC-001-component-specification.md) | Architecture, scanner strategies, security model, error codes, ARFA matrix, measured gate |
| [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md) | Quality record of 3.4.0, measured |
| [QD-V4103-COMPLIANCE](docs/quality/QD-V4103-COMPLIANCE.md) | Quality record of an earlier candidate of 3.4.0, measured |
| [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md) | Spec 4.8.1 compliance, measured |
| [QD-V460-COMPLIANCE](docs/quality/QD-V460-COMPLIANCE.md) | Spec 4.6.0 compliance, measured |
| [QD-V433-COMPLIANCE](docs/quality/QD-V433-COMPLIANCE.md) | Spec V4.3.3 compliance status |
| [Review log](docs/TEST-REVIEW.md) | Findings, fixes and decisions, pass by pass |

## Ecosystem

| Component | Attributes discovered | How it receives them |
|---|---|---|
| `kariricode/dependency-injection` | `#[Singleton]`, `#[Scoped]`, `#[Transient]`, `#[Tagged]`, `#[Lazy]`, `#[Decorator]` | the result of a scan, or `DiscoveredContainer`, which scans for you |
| `kariricode/event-dispatcher` | `#[EventListener]`, `#[OnEvent]` | a list of class names |
| `kariricode/observability` | `#[Traced]`, `#[Metered]`, `#[Logged]`, `#[Observable]` | `$scanner->discover(...)` |
| `kariricode/console` | `#[AsCommand]` | a callable that returns class names |

## Errors

A file or a class that a scan leaves out does not stop it. `getErrors()` maps each one to the reason, so check `hasErrors()` before you treat a result as complete:

| Left out | Key | Mode |
|---|---|---|
| A file over the size limit, or one that cannot be read | file path | token and reflection |
| A file whose class made a filter throw | file path | token |
| An unreadable directory | directory path | all |
| A class that passes direct namespace filters but raises a PHP `Error` while loading or cannot be autoloaded | class name | reflection |

```php
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

$file = sys_get_temp_dir() . '/Order' . bin2hex(random_bytes(8)) . '.php';
file_put_contents($file, '<?php final class Order {}');

$result = new FileScanner(maxFileSize: 10)->scan([$file]);
assert($result->count() === 0 && $result->hasErrors());
assert(array_values($result->getErrors()) === ['File size 26 exceeds the limit of 10 bytes.']);
unlink($file);
```

A scan that cannot go on throws. Every failure of this package extends the abstract `DiscoveryException` and implements one family of kariricode/contract (`NotFound`, `Configuration`, `Runtime`), so an HTTP edge maps it without knowing this package. Codes live in the block 8700–8799:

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

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |
| Error codes | 8700–8799 |

### Project stats

| Metric | Value |
|---|---|
| PHP source files | 49 |
| Source lines (`wc -l`) | 5,536 |
| Runtime dependencies | 2, interfaces only (kariricode/contract, psr/clock) |
| Filter types | 5 (Attribute, Interface, Namespace, Structural, Composite) |
| Scanner strategies | 4 (File, Attribute, Directory, Reflection) |
| Cache strategies | 3 (Memory, File, Chain) + PSR-16 bridge |
| PHP version | 8.4+ |
| ARFA compliance | 1.3 (level 1) · Spec 4.11.0 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 44 public types tagged `@api` are covered: within a major version, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification §32.3). The 6 types tagged `@internal` are implementation: other packages do not use them, and they may change in any release. Message texts, performance and cache or serialized formats are not part of the promise.

## Upgrading

4.0.0 (unreleased) refuses a cache directory that its group can write, with code 8721: run `chmod g-w` on it, or let the package create it. Under a umask of `002`, a directory that a deployment script makes has that permission.

4.0.0 names in `getErrors()` a class that two scanned files declare, and keeps the file whose path sorts first. Until 3.4.0 the last one that the file system answered stayed, without a word. Remove the copy, or scan paths that leave it out. The classes of a result are now in name order, whatever the order of the paths.

3.4.0 reports in `getErrors()` the files and classes that a scan leaves out. Code that refuses a result with errors, such as `ClassDiscoveryBridge::registerFromDiscovery()` of kariricode/dependency-injection, now refuses an incomplete scan: leave the file out of the scanned paths or raise the size limit.

3.4.0 refuses a discovery option set to `null`, which 3.3.0 replaced by the default, with code 8740: leave the key out to get the default.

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

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`), which runs this repository's configs. `kcode` is the release that [`.github/workflows/ci.yml`](.github/workflows/ci.yml) pins by version and SHA-256 (`KCODE_VERSION` and `KCODE_SHA256`). Download `kcode.phar` from that [release](https://github.com/KaririCode-PHP/devkit/releases), check its SHA-256 against the pinned one and put it on your `PATH` as `kcode`, once. Then:

```bash
composer install
kcode init         # the toolchain pinned in devkit.php (KaririCode Devkit, ADR-010)
composer quality   # cs-check · phpstan · psalm · complexity · test · infection · security · sbom
```

`composer infection` needs a coverage driver (pcov or Xdebug). The measured results of each check are in the [quality record](docs/quality/QD-V4110-COMPLIANCE.md).

## Documentation

- [SPEC-001: KaririCode\ClassDiscovery Component Specification](docs/spec/SPEC-001-component-specification.md)
- [Architecture decision records](docs/adr) (13)
- [QD-V4110-COMPLIANCE: kariricode/class-discovery 3.4.0](docs/quality/QD-V4110-COMPLIANCE.md)
- [QD-V4103-COMPLIANCE: kariricode/class-discovery](docs/quality/QD-V4103-COMPLIANCE.md)
- [QD-V480-COMPLIANCE: kariricode/class-discovery](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/class-discovery](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V4.3.3 Compliance — kariricode/class-discovery 2.1.0](docs/quality/QD-V433-COMPLIANCE.md)
- [Documentation — kariricode/class-discovery](docs/README.md)
- [ClassDiscovery V3.2 — Test Suite Deep Review](docs/TEST-REVIEW.md)
- [Comparison with five other packages](benchmarks/competition/README.md)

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

CI runs the same gate on every push and pull request; dependency changes in a PR also go through GitHub's dependency review. Security reports: see [SECURITY.md](SECURITY.md).

Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/class-discovery/issues).

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
