# ADR-012: A Generated Corpus for the Instruction Lane

**Status:** Accepted
**Date:** 2026-12-17
**Authors:** Walmir Silva <walmir.silva@kariricode.org>

## Context

The README states the scanner's speed, so Specification 4.8.1 §13.4 keeps
its instructions in a lane, `class-discovery/opcache`, gated by
`kcode perf:cachegrind` against the baseline committed in
`tools/quality/devkit-instructions.json`, with a tolerance of 1%.

Until 3.0.0 the lane scanned this package's own `src/`, which its comment
called a fixed tree of files. It is not fixed: every release that adds code
to `src/` gives the scanner more tokens to read. In 3.1.0 the failures of
ADR-011 grew `src/`, and on PHP 8.4.28 with OPcache the lane rose from
48,444,544 to 53,468,706 instructions, 10.4% over the baseline, while the
scanner's code had not become slower: the same branch code scanning the
`src/` of 3.0.0 counted 49,460,719. A lane whose input moves with the
package cannot tell a slower scanner from a larger package.

## Decision

The lane scans a corpus that it writes itself: 1,000 generated classes in
ten directories, the size of the corpus behind the README's figures
(SPEC-001 §4). Each class has a namespace, two imports (one aliased), a
class attribute, a typed constant, a property, a promoted constructor with
an attribute, and two methods, one with an attribute. The workload writes
the corpus before its passes and removes it after them, so both runs that
Cachegrind counts do the same work outside the passes, and their
difference is one steady scan. Each pass reads the number of classes it
found (E-094), and a run that does not find all 1,000 in every pass fails.

## Measurement

Counted by `kcode perf:cachegrind` (Devkit 1.9.0) on PHP 8.4.28 with
OPcache and without the JIT, in one environment, on the generated corpus:

| Code | Instructions of one steady pass |
|---|---|
| 3.0.0 (`main` before this change) | 635,068,481 |
| 3.1.0 | 633,588,055 |

The code of 3.1.0 runs 0.23% fewer instructions than that of 3.0.0, since
its loops append instead of copying (`KC-PERF-007`). The new baseline,
633,589,107, was written by `kcode perf:cachegrind --update-baseline` and
a second run counted 633,588,178.

## Consequences

- The lane gates the scanner's code: a release that grows `src/` no longer
  moves it.
- The baseline of 3.0.0 does not compare with the new one; the counts
  above, taken in one run environment, are the comparison.
- The gate runs where Valgrind is installed (`composer perf-cachegrind`);
  CI does not install it, so the quality record states where it ran.
