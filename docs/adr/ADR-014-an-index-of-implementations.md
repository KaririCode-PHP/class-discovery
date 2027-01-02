# ADR-014: An Index of Implementations

**Status:** Proposed
**Date:** 2027-01-02
**Authors:** Walmir Silva <walmir.silva@kariricode.org>

## Context

A container that receives an interface has to know which classes implement
it. An application with one implementation per port states that pair by hand
for each port, although a scan already read both declarations. To find the
pair without stating it, a package needs the answer to two questions that
`InterfaceFilter` does not cover:

- **Which classes implement the interface through their parents, or through
  an interface that extends it?** Token mode gives the names that a
  declaration writes. Reflection mode gives the complete list, and loads
  every scanned class for it.
- **Is the answer complete?** A container that picks the only
  implementation is wrong when the scan lost the second one. When two files
  declared the same class, the scan kept the one that the file system
  answered last, and said nothing.

## Decision

1. **`ImplementationIndex::of()` reads a discovery result** and gives, for
   each interface, the names of the classes that implement it, sorted. It
   follows parents and extended interfaces through the metadata of the
   result, so the scanned classes are not loaded.
2. **PHP answers for a type that the result does not hold**, such as an
   interface of a package. That type is loaded; one that the autoloader does
   not find adds its own name and nothing else.
3. **Only a class that can be built counts.** An interface, an abstract
   class, a trait and an enum implement nothing for this index.
4. **The index decides nothing.** One, several or no implementations are
   facts. Which one to use, and what to do with two, belongs to the package
   that asks.
5. **A class that two files declare is an error of the scan.** The result
   keeps the file whose path sorts first and names the other in
   `getErrors()`. The same file reached through two paths is no error.
6. **The classes and the errors of a result are in name order**, so it does
   not depend on the order in which the file system gives its entries. Only
   what the scan keeps is sorted: to sort every directory as it is read cost
   the lane `attribute-scan` 4% more instructions.

## Alternatives Considered

- **Extend `InterfaceFilter` to inherited interfaces.** Rejected: a filter
  sees one class at a time, and refuses a file by its text before the parent
  is known (ADR-013).
- **Use reflection mode.** Rejected for this purpose: it loads and runs
  every scanned file, and one class with a missing parent leaves the result
  incomplete.
- **Put the index in the container.** Rejected: event listeners, commands
  and plugins ask the same question, and the hierarchy of a scan belongs to
  the package that reads it.
- **Keep the last file of a repeated class, as before, and report it.**
  Rejected: the autoloader loads one of them, and which one the file system
  gives last differs between machines.

## Consequences

- A package asks one question, `implementationsOf($interface)`, and the
  answer is the same on every machine.
- Code that refuses a result with errors now refuses a tree where two files
  declare the same class. Both could not be loaded in one process.
- The file cache scans again after the upgrade: the format of its keys
  changes.
- PHP adds `Stringable` to a class with `__toString()`. Token mode reports
  it only when the declaration writes it, and so does the index.
- Names are compared as they are written. A declaration that writes the name
  of an interface in another case than the interface itself is listed under
  the name it wrote.

## References

- ADR-001 (tokens), ADR-003 (immutable results), ADR-013 (read less of each
  file); SPEC-001 §3 and §4.
