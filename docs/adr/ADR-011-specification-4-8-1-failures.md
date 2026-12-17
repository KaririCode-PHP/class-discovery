# ADR-011: Specification 4.8.1, the Failures of Class Discovery

**Status:** Accepted
**Date:** 2026-12-17
**Authors:** Walmir Silva <walmir.silva@kariricode.org>

## Context

Specification 4.7.0 states the shape of an exception (§8.4, E-073, E-074)
and the family it takes (E-075, E-076), and 4.8.0 checks both in §29.2.
The failures of 3.0 break the shape in four ways:

- **Texts from the caller.** `CacheIntegrityException::tampered()` and
  `InsecureCacheDirectoryException::because()` take the reason as a
  parameter, and `InvalidConfigurationException::option()` writes the type
  of the rejected value into the text (E-047).
- **Data only in the text.** A handler could read the missing path, the
  limit, the cache directory or the cycles only by parsing the message.
- **Families.** A scan path, the limits, the tree the scanner walks, the
  classes it reads and the options of the bridge all belong to the
  application. When one of them is wrong, only a change of the
  application's configuration or code fixes it: the Configuration family.
  3.0 gave a missing path the client fault NotFound, which an edge answers
  with a 404 and its message, and a symlink escape, a limit and a cycle the
  family of a dependency that failed, Runtime. A cache entry that decodes to
  a foreign type is what a dependency answered, and stays Runtime.
- **Shape.** The classes inherit the public constructor of
  `\RuntimeException`, and two of them carry two codes each.

Within 3.x the promise of §32.3 covers the constructors, the named
constructors and the families a caller catches.

## Decision

1. **Fixed texts and typed data.** Every failure states its rule in a fixed
   text and keeps its data in `public private(set)` properties: `$path`,
   `$link`, `$target`, `$root`, `$reached`, `$limit`, `$key`, `$directory`,
   `$cycles` and `$option`. No text repeats a rejected path or value; the
   messages name the depth and the count the scan reached, which the
   application configured. The properties keep `private(set)` and a default
   in 3.x, because a typed `readonly` property needs a constructor that
   2.x and 3.0 callers do not use; 4.0.0 promotes them in a private
   constructor.
2. **One named constructor per rule.** `notAResult()`, `symbolicLink()`,
   `permissionsUnreadable()`, `worldWritable()`, `ownedByAnotherUser()`,
   `notAnArray()`, `notAnInteger()`, `notABoolean()`, `notAString()` and
   `among()` replace `tampered()`, `because()`, `option()` and `chain()`,
   which stay, deprecated, until 4.0.0. The scanner, the cache and the
   bridge throw the new ones where they find the fault.
3. **The family of who fixes it.** `PathNotFoundException`,
   `SymlinkEscapeException`, `ScanLimitExceededException` and
   `CircularDependencyException` implement `Configuration` and keep their
   3.0 family until 4.0.0, so a `catch (NotFound)` or `catch (Runtime)`
   still works. `Category::of()` of kariricode/exception reads
   Configuration first.
4. **What 4.0.0 completes.** Private constructors, which 3.1.0 declares
   deprecated in every class; one class per code for 8710, 8711 and 8721,
   8722; one family per class. `ExceptionShapeTest` lists each of these
   until then, and fails on a new one.

## Alternatives Considered

- **Do it all in 3.1.0.** Rejected: a caller of `new PathNotFoundException(...)`,
  a `catch (NotFound)` or a call of `option()` would break inside 3.x.
- **Keep the path in the text.** Rejected by E-047: the path is the value
  the scanner rejected, and the handler now reads it from `$path`.
- **Base the classes on kariricode/exception.** Deferred: it would report
  the line that called the named constructor, but it adds a runtime
  dependency (ADR-002), a decision for 4.0.0.

## Consequences

- An edge answers every failure of the application's own setup as a fault
  of the server, without its text.
- A handler reads the data it needs from typed properties.
- Until 4.0.0 four classes implement two families and every class keeps a
  deprecated public constructor, as the conformance tests list.

## References

- KaririCode Specification 4.8.1, §8.4, §18, §29.2, §32.3; errata E-047,
  E-073 to E-076.
- ADR-002 (dependencies), ADR-006 (the cache) of this package.
- kariricode/exception, `Category::of()`.
