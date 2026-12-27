<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Contract;

/**
 * Cache abstraction for discovery results.
 *
 * Decouples scanning from caching strategy. Implementations range
 * from in-memory (dev) to file-based OPcache-friendly (production).
 *
 * Preconditions: Cache only discovery snapshots under stable keys and specify TTL in seconds; a miss is null.
 *
 * Thread-safety: Backend lifetime and synchronization determine sharing; clear affects the backend scope.
 *
 * Side effects: set/delete/clear write or remove cache entries; retrieval may expire data.
 *
 * References: ADR-006; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $cache comes from your application or an earlier example
 * $cache->set($key, $result, ttl: 3600);
 * $cache->get($key)?->getClasses();
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Contract\CacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
 * $cache = new MemoryCacheStrategy();
 * $cache->set('scan', new DiscoveryResult(), ttl: 60);
 * assert($cache instanceof CacheStrategy && $cache->has('scan'));
 * ```
 *
 * @api
 */
interface CacheStrategy
{
    /**
     * Retrieve cached discovery result.
     *
     * @param string $key Cache key (hash of scan configuration)
     *
     * @return DiscoveryResult|null Cached result or null on miss
     */
    public function get(string $key): ?DiscoveryResult;

    /**
     * Store discovery result in cache.
     *
     * @param string          $key    Cache key
     * @param DiscoveryResult $result Result to cache
     * @param int             $ttl    Time-to-live in seconds (0 = forever)
     */
    public function set(string $key, DiscoveryResult $result, int $ttl = 3600): void;

    /**
     * Remove a specific cached result.
     *
     * @param string $key Cache key to invalidate
     */
    public function delete(string $key): void;

    /**
     * Clear all cached discovery results.
     */
    public function clear(): void;

    /**
     * Check if a cached result exists and is valid.
     *
     * @param string $key Cache key
     *
     * @return bool True if valid cache entry exists
     */
    public function has(string $key): bool;
}
