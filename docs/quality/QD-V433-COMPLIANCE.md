# QD-V4.3.3 Compliance — kariricode/class-discovery 2.1.0

- **Status: PASS** — the gate passes locally and in CI (E-006)
- **Date:** 2026-12-08
- **Component:** kariricode/class-discovery 2.1.0; kariricode/contract 2.12.2 and psr/clock 1.0.0 locked
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

CI run [47915188389](https://github.com/KaririCode-PHP/class-discovery/actions/runs/47915188389)
passed the gate on PHP 8.4.28 at `8e63bf7`, the source of 2.1.0, with KaririCode Devkit 1.3.1.
2.1.0 makes `NamespaceFilter` match whole namespace segments (#9) and brings back
`CompositeFilter::any()` and `CompositeFilter::all()` (#10).

Toolchain amended 2026-12-02: the complexity check, the secret scan and
the SBOM run from KaririCode Devkit 1.3.1 (`kcode complexity`,
`kcode secret:scan` with its self-test, `kcode sbom`), and CI pins kcode
1.3.1 by version and SHA-256. The copies in `tools/` are gone; the tool
versions pinned in `devkit.php` do not change. The secret scan is new to
`composer security` here, and the SBOM is written to `sbom.cdx.json`.

## 1. Gate (Spec V4.3.3 §29.1)

Measured locally on 2026-12-07 at `8e63bf7`, on PHP 8.4.21 with pcov; the security gate, the SBOM
and line coverage again on 2026-12-08. CI reported the same tests and the same mutants.

| Gate | Command | Local result | CI |
|---|---|---|---|
| Composer metadata | `composer validate --strict` | valid | pass |
| Code style (PER-CS) | `composer cs-check` | clean, 0 of 103 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no suppressions | pass |
| Type coverage | `composer psalm` | errorLevel 1, 0 errors | pass |
| Complexity (§13) | `composer complexity` | 228 methods within budgets (readonly DPO constructors exempt, ADR-009) | pass |
| Tests incl. conformance (§29.2) | `composer test` | 319 tests, 1,462 assertions: unit 177, integration 108, conformance 34 | pass |
| Mutation | `composer infection` | 1,071 mutants: 930 killed, 1 errored, 140 escaped; MSI 86.93 %, covered MSI 86.93 %, mutation coverage 100 % (gate 80 %) | pass |
| Line coverage | PHPUnit + pcov | 97.88 % (830 of 848 statements), methods 92.57 % | not a CI step |
| Known vulnerabilities | `composer security` | no advisories in either lock; secret scan 0 findings, self-test ok | pass |
| SBOM | `composer sbom` | CycloneDX 1.5; runtime: kariricode/contract 2.12.2, psr/clock 1.0.0; the 113 toolchain components with scope `excluded` | pass |

## 2. Releases

The prerequisites this record listed while 2.0.0 was pending are done: kariricode/contract v2.11.0
was tagged, `composer.lock` is committed, the gate passed in CI, and v2.0.0 was released on
2026-11-27. The lock now holds kariricode/contract 2.12.2 from Packagist, with no path repository.

## 3. Verified against the real contract

`KaririCode\Contract\DI\ServiceProvider`, `DI\BindableContainer` and the six exception families
match what this package implements and calls: checked for 2.0.0 against contract `main` (62dea5b),
and the suites pass against kariricode/contract 2.12.2, the locked version. A factory passed to
`bind()` receives the container — stated by the contract's docblock and implemented that way by
kariricode/dependency-injection.

## 4. Known gaps (do not block the gate)

- Windows paths: the resolver normalizes `\`, but no Windows runner exercises it.
- The unreadable-`composer.json` test is skipped when tests run as root (file permissions do not
  bind root); it runs on CI's non-root runner.
- Rejection of a cache directory owned by another user is implemented (POSIX) but not exercised by
  the suite.
