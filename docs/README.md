# Documentation — kariricode/class-discovery

| Document | Purpose |
|---|---|
| [SPEC-001](spec/SPEC-001-component-specification.md) | Architecture, scanners, security model, error codes, ARFA matrix, measured gate |
| [ADR-001](adr/ADR-001-token-based-scanning.md) | Token-based scanning; FQCN resolution and class bodies (addenda) |
| [ADR-002](adr/ADR-002-zero-external-dependencies.md) | Dependencies: interfaces only — kariricode/contract and PSR-20 |
| [ADR-003](adr/ADR-003-immutable-discovery-results.md) | Immutable discovery results (ARFA 1.3 P1) |
| [ADR-004](adr/ADR-004-backed-enum-attribute-target.md) | Backed enum for `AttributeTarget` (E-003) |
| [ADR-005](adr/ADR-005-composition-over-inheritance.md) | Scanners compose the token engine |
| [ADR-006](adr/ADR-006-multi-tier-cache-strategy.md) | Memory → file cache; integrity and key identity (addendum) |
| [ADR-007](adr/ADR-007-quality-toolchain-per-spec.md) | Quality toolchain per Spec V4.3.3 (replaces the Devkit pipeline of 1.x; amended by ADR-010) |
| [ADR-008](adr/ADR-008-metadata-dpos-without-serializable-data.md) | Metadata DPOs do not declare `SerializableData` |
| [ADR-009](adr/ADR-009-parameter-budget-for-readonly-dpos.md) | Parameter budget and readonly DPO constructors |
| [ADR-010](adr/ADR-010-toolchain-through-kcode.md) | Toolchain through KaririCode Devkit with the root configs (amends ADR-007) |
| [ADR-011](adr/ADR-011-specification-4-8-1-failures.md) | Specification 4.8.1: the family of who fixes a failure, typed data, fixed texts; what 4.0.0 completes |
| [ADR-012](adr/ADR-012-a-generated-corpus-for-the-instruction-lane.md) | The instruction lane scans 1,000 generated classes, not this package's `src/` |
| [ADR-013](adr/ADR-013-read-less-of-each-file.md) | A scan reads less of each file: tables of ids, the text before the tokens, the header alone |
| [ADR-014](adr/ADR-014-an-index-of-implementations.md) | An index of the classes that implement each interface; a class that two files declare is an error (proposed) |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 3.4.0 against Specification 4.11.0 |
| [Compliance (QD-V4103)](quality/QD-V4103-COMPLIANCE.md) | Quality record of an earlier revision of 3.4.0, reviewed against Specification 4.10.3 |
| [Compliance (QD-V480)](quality/QD-V480-COMPLIANCE.md) | Gates against Specification 4.8.1, measured in CI |
| [Compliance (QD-V460)](quality/QD-V460-COMPLIANCE.md) | Gates against Specification 4.6.0, measured in CI |
| [Compliance (QD-V433)](quality/QD-V433-COMPLIANCE.md) | Gate status of 2.1.0 — PASS |
| [Review log](TEST-REVIEW.md) | Findings, fixes and decisions, pass by pass |
| [Security policy](../SECURITY.md) | Reporting, ASVS scope, threat model |
| [Changelog](../CHANGELOG.md) | Release notes, including the 1.x → 2.0.0 migration |
