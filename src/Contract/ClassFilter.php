<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Contract;

use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;

/**
 * Filter predicate for class discovery results.
 *
 * Applied during scanning to exclude non-matching classes before
 * result construction. Multiple filters compose with AND logic.
 *
 * Preconditions: Accept only on the supplied metadata; token-mode metadata is not equivalent to executing arbitrary source.
 *
 * Thread-safety: Implementations must document mutable dependencies; built-in immutable filters are shareable.
 *
 * Side effects: Contract itself does not perform I/O; predicates should not mutate discovery metadata.
 *
 * References: ADR-003; ADR-013
 *
 * Example:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Contract\ClassFilter;
 * use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
 *
 * final readonly class OnlyControllers implements ClassFilter
 * {
 *     public function accept(ClassMetadata $metadata): bool
 *     {
 *         return str_ends_with($metadata->shortName, 'Controller');
 *     }
 * }
 * ```
 *
 * @api
 */
interface ClassFilter
{
    /**
     * Determine whether a class should be included in results.
     *
     * @param ClassMetadata $metadata Class metadata to evaluate
     *
     * @return bool True if class passes the filter
     */
    public function accept(ClassMetadata $metadata): bool;
}
