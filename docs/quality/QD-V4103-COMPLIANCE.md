# QD-V4103-COMPLIANCE: kariricode/class-discovery

**Status: INCOMPLETE — not admitted.** Release candidate 3.4.0, review on
2026-12-27. Measured revision: `674c02e470c857a89580a0b44d0759631c148835`
([PR #28](https://github.com/KaririCode-PHP/class-discovery/pull/28),
[CI 52110999698](https://github.com/KaririCode-PHP/class-discovery/actions/runs/52110999698)).
The candidate's release metadata is prepared; no release is asserted by this
record. The next minor version covers the refusal
of options set to `null` and the new entries of `getErrors()`.
The historical quality measurements and hosted receipt below refer to the
specific earlier revision, not to the pending release revision. All applicable gates must be verified again for the revision published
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
| Coverage | `kcode test --coverage` and `kcode run phpunit --coverage-text --path-coverage` | §19.5 line and branch floors | 98.16% lines (962/980); 93.09% branches (1037/1114); Core 98.11% lines and 93.02% branches, full 395-test Xdebug 3.4.5 run on PHP 8.4.29 | PASS (hardened predecessor; see below) |
| Mutation | configured Infection command | MSI and covered MSI ≥ 80% | reported covered MSI 89%, 100% mutation code coverage; generated / directly killed / escaped / timeouts / errors: 1155 / 1036 / 116 / 3 / 0 | PASS (review anomalies separately) |
| Specification | `kcode spec:check` | zero failures/incomplete | 7 passed, 1 version warning | PASS |
| Examples | `kcode docs:examples:run` | no failed examples | 45 passed, 52 illustrative skipped | PASS (local documentation candidate) |
| Secret scan and fail-closed | `kcode secret:scan`, `kcode test --group=fail-closed` | zero findings; all security rejection tests pass | CI passed; 18 / 51 tests / assertions | PASS |
| Ordinary dependency audits | configured `composer security` | no advisory | CI passed on both locks | PASS |
| SBOM | `kcode sbom` | zero unresolved requirements | 114 component(s) (2 runtime, 0 development, 113 toolchain), 212 dependency edge(s), 0 unresolved requirement(s) | PASS |
| G6 combined security | `kcode security:scan` | all selected providers complete, zero blocking findings | six complete, zero findings on both measured predecessors; new documentation revision requires separate proof | INCOMPLETE (release candidate) |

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
No runtime statement changed in the documentation follow-up. The independent reviewer must still determine
whether all domain-semantic member documentation satisfies §17.1.

## Remaining review

ADR-011 schedules seven public exception constructors and the separation of codes 8721/8722 and 8710/8711 for 4.0.0. Existing exact inventory unchanged. G5 full disposition and independent G3 remain open.

The CI result does not establish independent review of all C1–C5
documentation criteria (G2) or no P0 across the whole package (G3).
The reported mutation timeouts/errors remain visible, not counted as direct
kills in this record. Record and resolve their disposition, retain the
exact coverage evidence and rerun the full owner-governed G6 for the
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
the old code and pass on the correction. The refusal of group write access
was taken back before the release (commit `a17a741d`), because it narrows
what 3.3.0 accepts. The corrected public candidate is
`9fc501bbafbb2cc88aaf19db3d6e9351f76e276a` (tree
`6f4c66fccd864c0ee28e5acc0e0c189ed8497c1b`, source archive
SHA-256 `a951100bb23dfe116812a5e14eae47cf80d79755b83777c819ce2e8a8c3a23f5`).
Its [CI 52113927767](https://github.com/KaririCode-PHP/class-discovery/actions/runs/52113927767)
passed the full quality and mutation steps, dependency review and SBOM.
The full local PHPUnit suite passed with 395 tests and 1,777 assertions.

An independently installed signed DevKit 1.14.1 PHAR (SHA-256
`1a2d56325b0b4e39a29f942567ea176c87094dc2cbdd945f2d447c1bf269d62b`)
executed the entire suite on PHP 8.4.29 and Xdebug 3.4.5:
overall 962/980 lines (98.16%) and 1037/1114 branches (93.09%);
Core domain 831/847 lines (98.11%) and 960/1032 branches (93.02%).
FileCacheStrategy reached 91/97 lines (93.81%) and 118/125 branches
(94.40%), and InsecureCacheDirectoryException reached 100% of lines
and branches. Raw coverage log SHA-256:
`b7c578f4c4e60f87f8193c759f05fa2814a07920f3fcee518ddfd780fda41ab8`.
The full suite ran without coverage exclusions; path coverage is separately
reported by PHPUnit and is not substituted for the specified branch floor.

The identical hardened runtime tree also passed the formal instruction
gate on PHP 8.4.28 and Valgrind 3.24.0; the original benchmark method,
baseline and one-percent tolerance were preserved. The numerical table
above belongs to the earlier measured predecessor and is not reused as an
exact measurement of the hardened revision. The initial G6 refresh
[52116727628](https://github.com/KaririCode-PHP/devkit/actions/runs/52116727628)
stopped before the scanners started because its independent DevKit hash
check still pinned 1.14.0. This is NOT_RUN for the security providers, not a
finding or a passing result. The corrected owner-controlled
[run 52117334513](https://github.com/KaririCode-PHP/devkit/actions/runs/52117334513)
then completed all six required providers on the exact hardened predecessor
`9fc501bbafbb2cc88aaf19db3d6e9351f76e276a`, without findings, and all
five recorded exit statuses were zero. The separately recomputed decision
was valid and passed with no reasons. The owner-control revision was
`171c95f7597596b789452b472c9e940267c385dc`, manifest SHA-256
`d57a450636f8fc9c2e08c3fa149cd646f0cf0940566ddaa2c2fbb4b1485e626d`;
the approved configuration and policy hashes above were unchanged.
The GitHub artifact 17979032254 has verified ZIP SHA-256
`4cb7f844462e4a842593324154826c9bc36f783f3ed38984149b268563bbda19`
and normalized security evidence SHA-256
`e6a4dd3221101379ef192e49278f6fa39cf964472d4bf27c7484f9b9eff0d188`.
The source, tree, lock hashes and archive manifest were independently
checked. The final documentation revision still requires its own fresh
complete G6 receipt and remaining applicable gates before signing.

## Independent source review and E-095 correction — 2026-12-28

An independent source review of all 49 tracked production files at
`c7edecf071bef1e50bfbd7e5d9b13d0a863a4d22` found that the documented
ConfiguratorBridge defaults were also applied to explicitly supplied `null`
values. Specification §31.1 distinguishes an absent option from an invalid
present option. The existing component SPEC-001 §9 defines the types and
accepted environment string forms, without nullable options.

Seven new rejection cases failed on the unchanged reviewed runtime. The
corrected implementation, `108dcd499164a8b7fe69cd9082d6cf0a8be74e5c`
(tree `603a99e9e391eddd48c2949cb88e6cd9fa613e24`), distinguishes an absent
key from a present one, validates a supplied cache directory even when
caching is disabled and retains `InvalidConfigurationException` (8740).
The accepted valid environment strings and absent-option defaults remain.
The changelog and component specification document the correction.

The isolated local run used the signed DevKit 1.14.2 with Specification
4.10.3, the committed locks, and PHP 8.4.29. Style, PHPStan max and serial
Psalm passed; complexity 262 methods / zero accepted breaches, algorithm
cost audit 49 files / zero findings, secret scan zero findings, spec check
7 passed / 1 historical version warning. The focused suite passed 18
cases / 50 assertions, the fail-closed group 28 / 79, the full suite 403 /
1,799, and executable documentation examples 47 passed / 50 illustrative.
Mutation, coverage, formal instruction gates and independent G6 on this
new source revision are not established by the predecessor's results.
The subsequent quality-record-only commit does not change runtime source.

### Open independent G3 and G5 dispositions

The source review does not establish G3 no-P0 or G5 zero known antipatterns.
The existing ADR-011 exact exception compatibility inventory remains in
force, including seven deprecated public constructors, four dual-family
exceptions, the two multi-code classes and the scheduled legacy named
constructors. It is not a waiver for any unrelated rule.

The three public stored-state getters `DiscoveryResult::getClasses()`,
`getErrors()` and `getScanDuration()` (contract and implementation) and
scanner public stored-state setters (`setCacheStrategy()`, plus
`DirectoryScanner::setMaxDepth()`, `setPattern()` and
`setFollowSymlinks()`) are current §18/§29.2 compatibility debt. Removing or
renaming these published contract methods or making a new constructor
argument mandatory would breach the current major-version API promise.
The proposed 4.0.0 migration is to replace stored-state getters with read-only
metadata/result properties and configure scanner collaborators and traversal
options at construction, adapting consumers to the new contract. This
proposal requires explicit maintainer disposition; it is not an accepted
exception or authorization to break API in 3.x. `getIterator()` is separately
imposed by PHP's `IteratorAggregate` contract and is not a stored-state getter.
Further component-boundary review, current exact-candidate evidence and
approval remain required before admission; do not mark G3 or G5 as passing.
