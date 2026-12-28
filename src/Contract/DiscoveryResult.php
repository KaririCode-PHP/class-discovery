<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Contract;

use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;

/**
 * Immutable container for class discovery scan results.
 *
 * Supports iteration, counting, filtering and merging without mutation.
 * Filtering and merging return new snapshots (ARFA 1.3 P1).
 *
 * Preconditions: Class keys are FQCNs; duration is in seconds; errors describe non-fatal scan failures.
 *
 * Thread-safety: The result container is immutable; any nested attribute instance must provide its own safety guarantees.
 *
 * Side effects: None; filter and merge create new snapshots, and the other result wins for duplicate class keys.
 *
 * References: ADR-003; SPEC-001
 *
 * Example:
 *
 *
 * ```php
 * use KaririCode\ClassDiscovery\Contract\DiscoveryResult;
 * use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult as Snapshot;
 *
 * $metadata = new ClassMetadata(name: 'Example\\Order', filePath: '/app/Order.php', namespace: 'Example', shortName: 'Order');
 * $result = new Snapshot(classes: ['Example\\Order' => $metadata]);
 * assert($result instanceof DiscoveryResult);
 * assert($result->count() === 1 && $result->getClass('Example\\Order') === $metadata);
 * assert(!$result->hasErrors());
 * ```
 *
 * @api
 *
 * @extends \IteratorAggregate<string, ClassMetadata>
 */
interface DiscoveryResult extends \Countable, \IteratorAggregate
{
    /**
     * All discovered class metadata entries.
     *
     * @return array<string, ClassMetadata> Keyed by FQCN
     */
    public function getClasses(): array;

    /**
     * Retrieve metadata for a specific class.
     *
     * @param string $className FQCN
     *
     * @return ClassMetadata|null Metadata or null if not found
     */
    public function getClass(string $className): ?ClassMetadata;

    /**
     * Whether a specific class was discovered.
     *
     * @param string $className FQCN
     *
     * @return bool True if class exists in results
     */
    public function hasClass(string $className): bool;

    /**
     * Filter results, returning a new DiscoveryResult.
     *
     * @param ClassFilter $filter Filter predicate
     *
     * @return self New result containing only matching classes
     */
    public function filter(ClassFilter $filter): self;

    /**
     * Merge with another result, returning a new instance.
     *
     * On FQCN collision, the other result's metadata takes precedence.
     *
     * @param self $other Result to merge
     *
     * @return self New merged result
     */
    public function merge(self $other): self;

    /**
     * Whether the scan encountered non-fatal errors.
     *
     * @return bool True if errors were collected
     */
    public function hasErrors(): bool;

    /**
     * Non-fatal errors encountered during scanning: what the result may lack.
     *
     * A file that cannot be read, is over the size limit or made a filter throw is
     * keyed by its path. A type that reflection mode cannot load, or that the
     * autoloader does not find, is keyed by its name.
     *
     * @return array<string, string> Keyed by file path or FQCN, value is error message
     */
    public function getErrors(): array;

    /**
     * Wall-clock scan duration in seconds (float precision).
     *
     * Returns 0.0 for cached or synthetic results.
     */
    public function getScanDuration(): float;
}
