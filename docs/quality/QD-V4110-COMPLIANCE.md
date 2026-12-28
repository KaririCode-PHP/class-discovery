# QD-V4110-COMPLIANCE: kariricode/class-discovery

Quality record of version 3.4.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`d2ac1b105`](https://github.com/KaririCode-PHP/class-discovery/commit/d2ac1b10592e5b203418a854fad77b09dfb46082),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The next commit adds these results and changes nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 114 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 261 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 49 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | class-discovery: 448,164,662 opcache (-7.75%); attribute-scan: 17,311,769 opcache (-4.13%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 411 tests, 1,813 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 98.28% (971 of 988), domain 98.24% (839 of 854); branches: 93.32% (1,047 of 1,122), domain 93.24% (965 of 1,035) | pass |
| Mutation | `composer infection` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 95%, 1,191 mutants, 48 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 44 tests, 814 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 27 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 48 run, 47 illustrative | pass |

## Reproduction

[CI run 52361540462](https://github.com/KaririCode-PHP/class-discovery/actions/runs/52361540462) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`d2ac1b10592e5b203418a854fad77b09dfb46082`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | The earlier reviews read the README, SECURITY.md, SPEC-001 and the changelog against the code. Since then only one line of the documentation index has changed, as the last review had asked. This review read that change and the whole 3.4.0 section of the changelog and found nothing to correct. |
| G3: a manual review for P0 issues | Accepted, no P0 | The earlier reviews tested the cache directory checks, the cache key, results that cannot be serialized and tampered cache entries, and found no critical defect. No file under src/ has changed since then. The package does not use kariricode/exception, so the end of support for its version 2 does not touch this release. |
| G4: the declared levels have evidence | Accepted | The earlier reviews checked the ASVS 5.0 level 1 table of SECURITY.md against the code and the tests it names; neither has changed since. The 44 conformance tests, which cover the ARFA 1.3 level 1 rules and the declarations in composer.json, pass on this revision. |

This review did not run the complete test suite, mutation testing or the performance measurements, and no Windows system was tested. An unreadable directory stops every scanner but DirectoryScanner with PHP's UnexpectedValueException, and DirectoryScanner skips it without an entry in getErrors(). In reflection mode, a class that the autoloader does not find is reported even when a name filter excludes it. The file cache accepts a directory that its group can write; the README asks you to remove that permission.
