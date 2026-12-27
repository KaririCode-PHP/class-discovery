# QD-V4103-COMPLIANCE: kariricode/class-discovery

**Status: INCOMPLETE — not admitted.** Release candidate 3.3.1, review on
2026-12-27. Measured revision: `674c02e470c857a89580a0b44d0759631c148835`
([PR #28](https://github.com/KaririCode-PHP/class-discovery/pull/28),
[CI 52110999698](https://github.com/KaririCode-PHP/class-discovery/actions/runs/52110999698)).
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
| Coverage | `kcode test --coverage` and `kcode run phpunit --coverage-text --path-coverage` | §19.5 line and branch floors | 98.20% lines (927/944); 92.86% branches (1001/1078), full 390-test Xdebug 3.4.5 run on PHP 8.4.28 | PASS (measured predecessor) |
| Mutation | configured Infection command | MSI and covered MSI ≥ 80% | reported covered MSI 89%, 100% mutation code coverage; generated / directly killed / escaped / timeouts / errors: 1155 / 1036 / 116 / 3 / 0 | PASS (review anomalies separately) |
| Specification | `kcode spec:check` | zero failures/incomplete | 7 passed, 1 version warning | PASS |
| Examples | `kcode docs:examples:run` | no failed examples | 45 passed, 52 illustrative skipped | PASS (local documentation candidate) |
| Secret scan and fail-closed | `kcode secret:scan`, `kcode test --group=fail-closed` | zero findings; all security rejection tests pass | CI passed; 18 / 51 tests / assertions | PASS |
| Ordinary dependency audits | configured `composer security` | no advisory | CI passed on both locks | PASS |
| SBOM | `kcode sbom` | zero unresolved requirements | 114 component(s) (2 runtime, 0 development, 113 toolchain), 212 dependency edge(s), 0 unresolved requirement(s) | PASS |
| G6 combined security | `kcode security:scan` | all selected providers complete, zero blocking findings | six complete, zero findings; hosted independent verification passed | PASS (measured predecessor) |

## Formal performance

Valgrind 3.24.0; PHP 8.4.28; baseline uses the same PHP version.
Uninstrumented steady-pass methodology and the tolerance of 1% remain unchanged.
No benchmark or baseline was updated in this review.

| Lane | Committed baseline | Measured instructions | Change | GC runs |
|---|---:|---:|---:|---|
| class-discovery/opcache | 485,807,310 | 464,790,559 | -4.3261% | 1/1 |
| attribute-scan/opcache | 18,058,229 | 17,574,490 | -2.6788% | 0/0 |

## Owner-governed G6 (§24)

The maintainer approved all six providers and the medium blocking policy.
Independent [owner-controlled hosted run 52112081411](https://github.com/KaririCode-PHP/devkit/actions/runs/52112081411)
bound the clean consumer revision `674c02e470c857a89580a0b44d0759631c148835`
(tree `f499f9f47efee9bc51b27d5ddb1f0537a587e4e7`, archive SHA-256
`3e0e7b2a4c2776df101fa085b806cdf846127dc5f8456e9650152ae64828ca24`) to owner-control revision
`436c8ef5a44913debd2dbfc268f13c21a4e4b2e1` and manifest SHA-256
`3b5c9e91b0d5ef0c40b803949a73168b44d3c1e60be56438fe5249f59c214ba7`.
The approved relocated configuration's raw SHA-256 is
`b703af954518c72d69eab9cf33c8060a2964c374592fc427b7d09c12248dc71d`;
the raw policy SHA-256 is
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`.
The downloaded GitHub artifact SHA-256 is
`e4d5425b00823a06071975eadfccff9eb99e2b666be478deeffb6dc5db89aa46`; normalized security evidence SHA-256:
`3972b5279b04a5cb95cc4d3e11b4d35cb1b009c23aa6ddcbd56c251046769f2d`.

The artifact ZIP digest matches GitHub metadata; all embedded manifest hashes,
consumer source archive and both committed locks plus the provisioned toolchain
lock were independently recomputed. Composer 2.11.4 runtime and toolchain
audits, Gitleaks 8.30.1, OpenGrep 2.2.0 source and configuration, and Psalm
6.19.1 taint each completed with zero findings. Secret scan, secret self-test,
fail-closed (18 / 51 tests / assertions), scan and verification exits were all
zero, and the recomputed decision was `passed: true` with no reasons. No
fallback or scope suppression occurred. This supersedes the earlier local
network-blocked scan for this exact predecessor; the documentation follow-up
requires fresh revision-bound evidence.

## Documentation review

The documentation follow-up adds explicit, source-specific C1–C5 reference
information for 40 public API types: role, preconditions, thread safety, observable
effects, usage and relevant decision records. Existing cookbook material is
retained. New examples exercise real constructors, lookups, refusal
diagnostics and adapters; application-dependent fragments remain labelled.
No runtime statement changed. The independent reviewer must still determine
whether all domain-semantic member documentation satisfies §17.1.

## Remaining review

ADR-011 schedules seven public exception constructors and the separation of codes 8721/8722 and 8710/8711 for 4.0.0. Existing exact inventory unchanged. G5 full disposition and independent G3 remain open.

The CI result does not establish independent review of all C1–C5
documentation criteria (G2) or no P0 across the whole package (G3).
The reported mutation timeouts/errors remain visible, not counted as direct
kills in this record. Record and resolve their disposition, complete any
remaining coverage evidence and rerun the full owner-governed G6 for the
new documentation-bound revision. No release or signed
tag should proceed until the applicable gates are satisfied.


## Independent cache integrity review

On the preceding documentation candidate, a group-writable 0770 directory
was incorrectly accepted and a circular array restored from a cache entry
caused a native call-stack error under Xdebug. The correction refuses group
write access with the existing configuration failure code 8721 and checks
array references on an explicit depth-first stack, distinguishing active
cycles from already validated shared arrays. A cyclic repeated-attribute
chain is also refused. The tests preserve shared acyclic references and
deep valid arguments, while the cyclic and group-writable controls fail on
the old code and pass on the correction. The exact corrected candidate
requires new full quality, mutation, performance and G6 evidence.
