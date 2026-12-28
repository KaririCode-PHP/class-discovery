<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Contract;

/**
 * Core abstraction for class discovery scanners.
 *
 * Defines the scanning contract used by all discovery strategies.
 * Implementations select between token-based, reflection-based,
 * or composer-based scanning depending on use case.
 *
 * ## Strategy Selection
 *
 * | Strategy         | Use case                               |
 * |------------------|----------------------------------------|
 * | AttributeScanner | PHP 8+ attribute discovery            |
 * | FileScanner      | Token-based class listing             |
 * | DirectoryScanner | Recursive filesystem scan             |
 * | ReflectionScanner | Runtime introspection of trusted code |
 *
 * Ref: Gamma et al., "Design Patterns" (1994) — Strategy Pattern §5.9
 *
 * Preconditions: Caller chooses permitted paths and explicit filtering/cache settings; implementations may have different execution trust requirements.
 *
 * Thread-safety: Configure mutable scanners before overlapping use; implementation owns cache synchronization.
 *
 * Side effects: scan may read or execute source depending on implementation; clearCache may remove entries.
 *
 * References: ADR-001; ADR-005; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * $result = $scanner->scan(['src/', 'modules/']);
 * $result->hasClass(HomeController::class);
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Contract\Scanner;
 * use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
 * $scanner = new FileScanner();
 * assert($scanner instanceof Scanner && $scanner->scan([])->count() === 0);
 * ```
 *
 * @api
 */
interface Scanner
{
    /**
     * Scan paths for discoverable classes.
     *
     * Paths can be absolute, relative (resolved from CWD), or glob patterns.
     * All active filters are applied (AND logic). Results are immutable.
     *
     * @param array<string> $paths Directories to scan
     *
     * @return DiscoveryResult Immutable scan results
     *
     * @throws \KaririCode\ClassDiscovery\Exception\DiscoveryException On critical scanning error
     */
    public function scan(array $paths): DiscoveryResult;

    /**
     * Add filter to scanner pipeline.
     *
     * Filters are applied in insertion order (AND logic).
     * Use CompositeFilter for OR logic.
     *
     * @param ClassFilter $filter Filter to apply
     *
     * @return self For method chaining
     */
    public function addFilter(ClassFilter $filter): self;

    /**
     * Set cache strategy for scan results.
     *
     * The cache key covers the scanner with its limits, the paths and the filters.
     * Default TTL: 3600s. A changed file is not noticed: clear the cache at each
     * deploy.
     *
     * @param CacheStrategy $cache Cache implementation
     *
     * @return self For method chaining
     */
    public function setCacheStrategy(CacheStrategy $cache): self;

    /**
     * Clear all caches for this scanner instance.
     */
    public function clearCache(): void;
}
