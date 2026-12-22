# ADR-013: Read Less of Each File

**Status:** Proposed
**Date:** 2026-12-22
**Authors:** Walmir Silva <walmir.silva@kariricode.org>

## Context

A scan tokenized every file whole and then asked each token what it was with
`PhpToken::is()`, often with a list of ids and texts. Two thirds of the time
went to those questions. An attribute scan cost the same as a complete one:
42 ms over 426 files to find three classes. `ReflectionScanner` read every
class body to use nothing but the names.

kariricode/parser had measured the same kind of work before. Three of its
findings apply here: keep the ids of the tokens in a list of their own and
look them up in tables, prefer one native call to a loop, and do not compute
what nobody asked for.

## Decision

1. `TokenStream` keeps the ids apart (`array_column()`, one native call), and
   a question about a token is an `isset()` on a table of ids.
2. **A filter may refuse a file by its text.** `SourceFilter::mayAccept()`
   runs before the file is tokenized. However PHP code imports a class, the
   last segment of its name is written in the file, so a text without it
   cannot name the class. True means "read it"; only a certain no is false.
   `AttributeFilter`, `InterfaceFilter` and `CompositeFilter` implement it.
3. **`new FileScanner(members: false)` reads the header alone**: everything
   up to the `{` of the body. `methods`, `properties` and `traits` are empty.
   A pattern finds the `{` past comments and strings; when what it found does
   not end in a declaration and its `{`, the whole file is read.
   `ReflectionScanner` uses it to list the names.
4. A file whose text has no `class`, `interface`, `trait` or `enum` followed
   by a space or a comment is not tokenized.
5. **kariricode/parser is not a dependency.** See below.

## Measurements

`benchmarks/competition` over the code of its own packages, 426 files, PHP
8.4.28, OPcache on, JIT off, fastest of 35 samples on a 2-core VM.

| Scan | Before | Now |
|---|---:|---:|
| `AttributeScanner`, an attribute that three classes have | 42.0 ms | 2.9 ms |
| `FileScanner(members: false)` | — | 7.9 ms |
| `FileScanner`, complete | 36.8 ms | 31.8 ms |

The instruction lane of ADR-012, 1,000 small classes read whole, falls from
669.5 to 486.1 million instructions on the same machine (−27%). A second lane,
`attribute-scan`, counts the same corpus scanned for an attribute that one
class has.

The results are the same: over 11,048 types of 13 repositories and their
packages, the complete metadata, the headers and seven attribute scans equal
those of the version before.

## Why not kariricode/parser

`PhpParser::parse()`, syntax only, takes 742 ms for 962 files that a complete
scan reads in 101 ms, directory traversal included, and `members: false` in
22 ms. It builds a tree of every expression, and it has no mode that stops at
the declarations. The one thing it would add is the arguments of an attribute
without loading the class, which no consumer asks for: a package that needs
arguments loads the few classes found with `ReflectionScanner`.

The decision is worth another look if the parser gets a mode that reads only
declarations, or if a consumer needs arguments from code it must not load.

## Consequences

- A filter is not asked about a file that another filter refuses by its text.
  What it would have thrown for that file no longer appears in `getErrors()`.
- With `members: false`, a type without methods and one whose methods were not
  read look the same, and an attribute on a method finds nothing. The cache
  keeps the two kinds of scan apart.
- The tokens still have to be produced: tokenizing is now more than half of a
  complete scan, and no change in this package makes it cheaper.

## Alternatives Considered

- **Members read when first asked for**, with a lazy object. The same gain
  without a parameter, but the metadata would hold the source of every file,
  a cache or a comparison would read them all, and a failure would appear
  while reading a property. Rejected.
- **Finding types with a pattern alone**, as Composer's class map does.
  Rejected: ADR-001 reads tokens because a pattern is wrong about heredocs
  and strings. Here the pattern only says where to stop reading.

## References

- ADR-001, ADR-005, ADR-012.
- kariricode/parser, "Lexer Hot-Path Optimisations", "Indexed Native Path"
  and "Performance Locks".
