# Security Policy — kariricode/class-discovery

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

Supported version: the latest 3.x release.

## Reporting

Report vulnerabilities privately to [security@kariricode.org](mailto:security@kariricode.org), not through public issues.
Include the affected version, a reproduction and the impact you observed.
Security fixes target the latest release line.

## Scope and level

ASVS 5.0, **Level 1** (`extra.kariricode.asvs`). The package has no network, authentication
or session surface; it reads source files and writes a cache. The applicable chapters are
V1.5 Safe Deserialization, V5 File Handling (V5.3 File Storage) and V16.5 Error Handling.

## Threat model

Assets: the integrity of the host process and of the files the cache writes.
Trust boundaries: scanned source (data in token mode, executed code in reflection mode),
the cache directory, and configuration values.

| Threat | Control | Evidence |
|---|---|---|
| Code execution while scanning | Token mode never `require`s scanned files | ADR-001 |
| Code execution in reflection mode | Autoloading executes files: `ReflectionScanner` is for trusted code only | SPEC-001 §5 |
| Symlink escape (CWE-22) | Followed links must resolve to the root or below `root/`, separator-aware; fail closed with 8702 | `DirectoryScannerIntegrationTest` |
| Resource exhaustion | Inclusive bounds on file size (a larger file is skipped and named in `getErrors()`), file count (8711) and depth (8710) | `FileScannerIntegrationTest` |
| Object injection through the cache (CWE-502) | `unserialize()` restricted to an allow-list of result classes — ASVS v5.0.0-1.5.2 | `FileCacheStrategyTest` (a gadget is proven never to wake) |
| Cache tampering in a shared directory (CWE-377) | Directory must be private (not a symlink, not world-writable, owned by the user); a group-writable one is accepted, so keep write permission from the group; created 0700; temp files via `tempnam()`; keys hashed into file names; 8721/8722 | `FileCacheStrategyTest` |
| Misconfiguration | An option of the wrong type is refused, not replaced by a default; 8740 | `ConfiguratorBridgeTest` |
| Information exposure through errors | Messages carry local paths for developers; each exception implements a contract family so an edge maps it to a status instead of echoing the message | SPEC-001 §6 |

## ASVS 5.0 requirement map

The target is level 1; level 2 rows are listed where the package already helps.
ASVS verifies applications, so each row names what the package does and what stays
with the application. Requirement texts:
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0).

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.3.2 no dynamic code | 1 | token mode reads scanned files as data and never `require`s them | run `ReflectionScanner`, which autoloads and so executes files, over trusted code only | ADR-001, SPEC-001 §5 |
| V1.5.2 safe deserialization | 2 | the file cache calls `unserialize()` with an allow-list of result classes, so a gadget payload never wakes and an entry it cannot restore or that contains cyclic metadata is a miss; the cache directory must be private (not a symlink, not world-writable, owned by the user; 8721, 8722), is created 0700, and temporary files come from `tempnam()` | give the cache a directory that its group cannot write: it is accepted, and a member of the group can then replace entries | `FileCacheStrategyTest::objectInjectionPayloadIsNeverInstantiated`, `entryWithAnUnrestorableArgumentObjectIsAMiss`, `malformedEntryIsPurged`, `createsAPrivateDirectory`, `refusesAWorldWritableDirectory`, `cyclicArgumentArrayIsPurged`, `cyclicAttributeOccurrenceIsPurged`, `refusesASymlinkedDirectory`, `uncreatableDirectoryFailsClosedWithoutAWarning` |
| V2.2.1 input validation | 1 | an option of the wrong type, `null` included, is refused (8740) instead of replaced by a default; numeric strings and boolean words are read as numbers and booleans, as environment variables give them | the range of a number is not checked: give limits above zero | `ConfiguratorBridgeTest::invalidOptionsFailFast` |
| V5.3.2 file paths | 1 | followed links must resolve to the root or below it, separator-aware, else 8702; symlinks are skipped by default; cache keys are hashed into file names, so a key cannot address a path outside the directory | — | `followedSymlinkToASiblingSharingThePrefixIsRejected`, `symlinksAreSkippedByDefault`, `keysCannotAddressPathsOutsideTheDirectory` |
| V15.2.2 resource-demanding functionality | 2 | inclusive bounds on file size, file count (8711) and depth (8710) | size the bounds for the largest tree scanned | `maxFilesIsEnforced`, `filesAboveTheSizeLimitAreSkippedAndReported`, `maxDepthExceededThrows` |
| V16.5.1 generic error messages | 2 | messages carry local paths, for developers; every exception implements a contract family, so an edge maps it to a status | answer clients without exception messages | SPEC-001 §6 |

## Out of scope

- Running `ReflectionScanner` over untrusted code.
- Secrets: the package neither reads nor stores credentials.

## Supply chain

The lock file is committed, `composer security` audits the locked set, `composer sbom`
emits a CycloneDX 1.5 SBOM, and CI pins every action by commit SHA (Spec §32).

## Fail-closed regression suite

Run `kcode test --group=fail-closed` to execute the fault-injection and
rejection controls explicitly. The Composer security gate includes this group;
it complements and does not replace the owner-governed G6 provider evidence.

## Risk-based remediation targets

For official supported releases, the maintainer applies these verified
severity-based targets (ASVS 5.0 V15.1.1). The targets are calendar days
from confirmed severity:

| Priority | Triage and remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; remediation within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

Specification §24.6 remains binding, including acknowledgement, confidential
handling, impact assessment, regression testing and coordinated disclosure.
Where another approved policy imposes a stricter deadline, that deadline
applies. A maintainer-approved exception must document the mitigating
controls, reason, responsible owner and an expiry date; an expired exception
requires renewed assessment. The target is a risk-based remediation
objective, not a guarantee or a waiver of a failing security gate.
