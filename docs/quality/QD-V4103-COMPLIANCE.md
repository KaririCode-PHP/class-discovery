# QD-V4103-COMPLIANCE: kariricode/class-discovery

**Status: INCOMPLETE — not admitted.** Release candidate 3.3.1, review on
2026-12-27. Measured revision: `5af8d90d4e8dfa51fd969703c74c39f78c3f599e`
([PR #28](https://github.com/KaririCode-PHP/class-discovery/pull/28),
[CI 52110140669](https://github.com/KaririCode-PHP/class-discovery/actions/runs/52110140669)).
The candidate's release metadata is prepared; no release is asserted by this
record. All applicable gates must be verified again for the revision published
under a signed tag.

**Standards:** current normative Specification 4.10.3; existing package
declaration 4.8.1, ARFA 1.3 level 1, ASVS 5.0 level 1. The signed
DevKit 1.14.0 PHAR has SHA-256
`02abb14ae870e1a0c11c337f031057e48ac8541bba5bc97f5600d2f0f260e86b`.
It bundles Specification 4.10.1. The later E-100 exception transport is
exclusive to the Parser; 4.10.3 changes no normative rule. No claim of new
conformance level is made.

## Gate record (§29.1)

| Check | Command | Budget | Measured result | Status |
|---|---|---|---|---|
| Style | `composer cs-check` | zero fixes | CI passed | PASS |
| PHPStan | `composer phpstan` | level max, zero errors | CI passed | PASS |
| Psalm | `composer psalm` | errorLevel 1, zero errors | CI passed; local serial analysis also passed | PASS |
| Complexity | `composer complexity` | §13 | 257 methods; 0 accepted breaches | PASS |
| Algorithmic cost | `kcode perf:audit` | no unaccepted findings | zero findings | PASS |
| Instruction gate | `kcode perf:cachegrind --json` | 1% per lane | exact lanes below | PASS |
| Unit and conformance tests | `kcode test` and configured suites | all pass | 390 / 1,761 tests / assertions | PASS |
| Coverage | `kcode test --coverage` and `kcode run phpunit --coverage-text --path-coverage` | §19.5 line and branch floors | 98.20% lines (927/944); 92.86% branches (1001/1078), Xdebug 3.4.5; measured at cc7749f before Group annotation-only changes; exact final run remains required | INCOMPLETE (recheck final revision) |
| Mutation | configured Infection command | MSI and covered MSI ≥ 80% | reported covered MSI 89%, 100% mutation code coverage; generated / directly killed / escaped / timeouts / errors: 1155 / 1036 / 116 / 3 / 0 | PASS (review anomalies separately) |
| Specification | `kcode spec:check` | zero failures/incomplete | 7 passed, 1 version warning | PASS |
| Examples | `kcode docs:examples:run` | no failed examples | 11 passed, 52 illustrative skipped | PASS |
| Secret scan and fail-closed | `kcode secret:scan`, `kcode test --group=fail-closed` | zero findings; all security rejection tests pass | CI passed; 18 / 51 tests / assertions | PASS |
| Ordinary dependency audits | configured `composer security` | no advisory | CI passed on both locks | PASS |
| SBOM | `kcode sbom` | zero unresolved requirements | 114 component(s) (2 runtime, 0 development, 113 toolchain), 212 dependency edge(s), 0 unresolved requirement(s) | PASS |
| G6 combined security | `kcode security:scan` | all selected providers complete, zero blocking findings | 4 of 6 complete; 2 isolated Composer reports unavailable | INCOMPLETE |

## Formal performance

Valgrind 3.24.0; PHP 8.4.28; baseline uses the same PHP version.
Uninstrumented steady-pass methodology and the tolerance of 1% remain unchanged.
No benchmark or baseline was updated in this review.

| Lane | Committed baseline | Measured instructions | Change | GC runs |
|---|---:|---:|---:|---|
| class-discovery/opcache | 485,807,310 | 464,790,501 | -4.3262% | 1/1 |
| attribute-scan/opcache | 18,058,229 | 17,578,380 | -2.6572% | 0/0 |

## Owner-governed G6 (§24)

The maintainer approved the six-provider configuration and the medium blocking
policy under §24.3. Raw owner-configuration digest:
`eefe8a6e882813ece18b885f26d575e70afcfcb3df705db6c4984caa3f66aba2`; raw policy digest:
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`. The scan binds the clean candidate revision and source archive
digest `34e2859ccda2a34f5b7c9de6ca3c16e4ec0f545166ee03468117d529db3947b1`. Normalized evidence SHA-256:
`367f9f8b04716009d1741f4724c01ce12a83153c7a2cd358e2c5ab78d8599509`.

Gitleaks 8.30.1, OpenGrep 2.2.0 source and configuration checks, and Psalm
6.19.1 taint analysis each completed with zero findings. Psalm ran with
single-CPU affinity to avoid a platform IPC-socket restriction, with the
same pinned provider and configuration. No finding or scope was suppressed.

Both isolated Composer 2.11.4 audits returned no admissible report; a
separate exact-environment diagnostic reproduced cURL error 6, failure
to resolve the official Packagist host. The ordinary CI audits are recorded
separately and cannot replace the mandatory owner-governed reports. The
overall G6 verdict is INCOMPLETE; zero completed-provider findings does not
establish security admission.

## Remaining review

ADR-011 schedules seven public exception constructors and the separation of codes 8721/8722 and 8710/8711 for 4.0.0. Existing exact inventory unchanged. G5 full disposition and independent G3 remain open.

The CI result does not establish independent review of all C1–C5
documentation criteria (G2) or no P0 across the whole package (G3).
The reported mutation timeouts/errors remain visible, not counted as direct
kills in this record. Record and resolve their disposition, complete any
missing coverage evidence, and rerun the full owner-governed G6 on an
authorized runner that can reach the advisory source. No release or signed
tag should proceed until the applicable gates are satisfied.
