# Discovery competition

The same directory scanned by six packages, from nothing and without a cache.

```bash
composer install --working-dir=benchmarks/competition
php benchmarks/competition/run.php
php benchmarks/competition/run.php --directory=src --only="KaririCode;Composer"
```

The packages are pinned by `composer.lock` and are not dependencies of
kariricode/class-discovery. Their own code is the directory scanned, so the
numbers can be reproduced.

| Column | What is asked |
|---|---|
| names | every type of the directory; for KaririCode, `new FileScanner(members: false)`, which also gives the parent, the interfaces, the modifiers and the attributes |
| attribute | the types that carry `#[Attribute]` |
| members | everything above plus methods and properties, with their attributes |

## Results of 2026-12-22

PHP 8.4.28, OPcache on, JIT off, 2-core VM, 426 files; fastest of 5 rounds of
7 samples, one process per package and round, in an order that rotates. In
parentheses, how many types were found.

| Package | names | attribute | members |
|---|---:|---:|---:|
| **KaririCode** | 7.9 ms (405) | 2.9 ms (3) | 31.8 ms (405) |
| Composer class-map-generator 1.9.2 | 14.3 ms (424) | — | — |
| Classy 3.3.0 | 33.5 ms (428) | — | — |
| Nette RobotLoader 4.1.4 | 34.2 ms (407) | — | — |
| League ConstructFinder 1.6.0 | 38.0 ms (428) | — | — |
| Spatie StructureDiscoverer 2.5.0 | 84.6 ms (424) | 72.1 ms (3) | — |

A dash is something the package does not do.

## Reading them

- KaririCode reports the first type of each file, the one an autoloader can
  find by its name. The other packages list every type of a file, and some
  count what a condition declares.
- On 962 other files the order is the same: 21.9 ms for the names against 46.8
  for Composer and 330.6 for Spatie; 17.7 ms against 306.6 for an attribute
  that 51 types carry.
- Differences under about 10% are within what two runs on this machine differ
  by. Compare columns, not runs.
