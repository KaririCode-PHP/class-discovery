# QD-V480-COMPLIANCE: kariricode/class-discovery

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of `main` at `3799d2314ea653bb4ef50f10a745069d5ad073e6`
(2026-12-22), [run 51032154712](https://github.com/KaririCode-PHP/class-discovery/actions/runs/51032154712), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.3.0, whose code is that of this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 113 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 257 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 49 file(s) in 48 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `composer perf-cachegrind` | within 1% of the baseline | class-discovery 485,807,253 and attribute-scan 18,058,409 instructions per steady pass on the generated corpus of ADR-012, PHP 8.4.28, OPcache without the JIT, +0.00% of the baseline (local run) | pass |
| Unit tests | `composer test` | every suite passes; failOn* set | 390 tests, 1761 assertions | pass |
| Mutation | `composer infection` | MSI and covered MSI ≥ 80% | covered-code MSI 89%, mutation code coverage 100%, 116 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 63 examples: 11 passed, 0 failed, 52 illustrative not run. | pass |

PHPStan and Psalm run without a baseline, and the `perf:audit` baseline is empty.

The warning of `kcode spec:check` says that kcode 1.9.0 checks against the
4.8.0 manifest it bundles while the component declares 4.8.1, a patch that
changes no rule (E-093).

## Reproduction

CI repeats every row above but the instruction counts on each push to
`main` ([run 51032154712](https://github.com/KaririCode-PHP/class-discovery/actions/runs/51032154712)). CI does not install Valgrind: `composer
perf-cachegrind` runs where it is installed, against the baseline in
`tools/quality/devkit-instructions.json` (PHP 8.4.28, OPcache mode). 3.3.0
wrote that baseline again after the scan came to read less of each file, and
added the lane `attribute-scan` (ADR-013). On the corpus of ADR-012 the code of
3.1.0 counted 633,588,055 instructions, and the same scan now counts
485,807,253.

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
| Private constructors, and one code per class for `InsecureCacheDirectoryException` and `ScanLimitExceededException` (§8.4): listed in `tests/Conformance/ExceptionShapeTest.php` | 4.0.0 (ADR-011) |
