# QD-V480-COMPLIANCE: kariricode/class-discovery

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of `main` at `e67c99a0bc1d475811fd479a75ab0e99ba163f29`
(2026-12-17), [run 50119144489](https://github.com/KaririCode-PHP/class-discovery/actions/runs/50119144489), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.1.0, released from this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 107 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 247 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 48 file(s) in 44 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `composer perf-cachegrind` | within 1% of the baseline | class-discovery/opcache: 633,588,178 instructions per steady pass on the generated corpus of ADR-012, PHP 8.4.28, OPcache without the JIT, −0.00% of the baseline (local run) | pass |
| Unit tests | `composer test` | every suite passes; failOn* set | 345 tests, 1619 assertions | pass |
| Mutation | `composer infection` | MSI and covered MSI ≥ 80% | covered-code MSI 87%, mutation code coverage 100%, 137 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 61 examples: 10 passed, 0 failed, 51 illustrative not run. | pass |

PHPStan and Psalm run without a baseline, and the `perf:audit` baseline is empty.

The warning of `kcode spec:check` says that kcode 1.9.0 checks against the
manifest of Specification 4.8.1 while the component declares 4.8.1, a patch
that changes no rule (E-093).

## Reproduction

CI repeats every row above but the instruction counts on each push to
`main` ([run 50119144489](https://github.com/KaririCode-PHP/class-discovery/actions/runs/50119144489)). CI does not install Valgrind: `composer
perf-cachegrind` runs where it is installed, against the baseline in
`tools/quality/devkit-instructions.json` (PHP 8.4.28, OPcache mode). 3.1.0
wrote that baseline again for the generated corpus of ADR-012; on that
corpus, in one environment, the code of 3.0.0 counts 635,068,481
instructions and that of 3.1.0 counts 633,588,055.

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
| Dependency review in CI needs the repository's dependency graph | author |
| Private constructors, and one code per class for `InsecureCacheDirectoryException` and `ScanLimitExceededException` (§8.4): listed in `tests/Conformance/ExceptionShapeTest.php` | 4.0.0 (ADR-011) |
