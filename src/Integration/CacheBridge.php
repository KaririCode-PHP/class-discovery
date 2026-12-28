<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Integration;

use KaririCode\ClassDiscovery\Contract\CacheStrategy;
use KaririCode\ClassDiscovery\Contract\DiscoveryResult;

/**
 * Bridge to KaririCode\Cache PSR-16 simple cache.
 *
 * Adapts PSR-16 SimpleCache to CacheStrategy contract,
 * enabling transparent use of Redis, Memcached, or any
 * PSR-16 compliant cache with the discovery system.
 *
 * Optional dependency: kariricode/cache
 *
 * Preconditions: Pass a PSR-16-compatible cache and a prefix reserved for discovery keys.
 *
 * Thread-safety: Depends on the injected cache implementation; concurrent clear and updates require application coordination.
 *
 * Side effects: Reads and writes prefixed entries; clear delegates to the backing cache and can affect its whole namespace.
 *
 * References: ADR-006; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Integration\CacheBridge;
 *
 * $scanner->setCacheStrategy(new CacheBridge($psr16Cache, 'app_discovery_'));
 * ```
 *
 * Executable demonstration using the repository in-memory test adapter:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Integration\CacheBridge;
 * use KaririCode\ClassDiscovery\Tests\Support\InMemorySimpleCache;
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
 *
 * $backing = new InMemorySimpleCache();
 * $bridge = new CacheBridge($backing, 'discovery_');
 * $bridge->set('scan', new DiscoveryResult(), ttl: 60);
 * assert($backing->has('discovery_scan') && $bridge->get('scan')?->count() === 0);
 * ```
 *
 * @api
 */
final readonly class CacheBridge implements CacheStrategy
{
    /**
     * @param object $simpleCache PSR-16 CacheInterface instance
     *                            (typed as object to avoid hard dependency on psr/simple-cache)
     * @param string $prefix      Key prefix to avoid collisions
     *
     * @phpstan-param \Psr\SimpleCache\CacheInterface $simpleCache
     */
    public function __construct(
        private object $simpleCache,
        private string $prefix = 'kc_discovery_',
    ) {}

    public function get(string $key): ?DiscoveryResult
    {
        return self::resultOrMiss($this->simpleCache->get($this->prefix . $key));
    }

    /** What the PSR-16 cache returned, when it is a result; anything else is a miss. */
    private static function resultOrMiss(mixed $cached): ?DiscoveryResult
    {
        return $cached instanceof DiscoveryResult ? $cached : null;
    }

    public function set(string $key, DiscoveryResult $result, int $ttl = 3600): void
    {
        $this->simpleCache->set(
            key: $this->prefix . $key,
            value: $result,
            ttl: $ttl > 0 ? $ttl : null,
        );
    }

    public function delete(string $key): void
    {
        $this->simpleCache->delete($this->prefix . $key);
    }

    public function clear(): void
    {
        // PSR-16 clear() clears everything — not ideal.
        // Prefer iterating known keys if the cache supports it.
        $this->simpleCache->clear();
    }

    public function has(string $key): bool
    {
        return $this->simpleCache->has($this->prefix . $key);
    }
}
