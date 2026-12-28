<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Cache;

use KaririCode\ClassDiscovery\Contract\CacheStrategy;
use KaririCode\ClassDiscovery\Contract\DiscoveryResult;

/**
 * Multi-tier cache: checks each tier in order, promotes on miss.
 *
 * Typical configuration: Memory (L1) → File (L2).
 * On L1 miss + L2 hit, result is promoted to L1.
 *
 * Preconditions: Pass tiers in preferred lookup order with an appropriate TTL policy.
 *
 * Thread-safety: Underlying tiers determine concurrency safety; the chain does not add locking.
 *
 * Side effects: Reads tiers in order, repopulates earlier tiers on later hit, and delegates writes/deletes/clear to tiers.
 *
 * References: ADR-006; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Cache\ChainCacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Cache\FileCacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
 *
 * $scanner->setCacheStrategy(new ChainCacheStrategy(
 *     new MemoryCacheStrategy(),
 *     new FileCacheStrategy('/var/cache/discovery'), // a file hit is promoted to memory
 * ));
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Cache\ChainCacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
 * $first = new MemoryCacheStrategy();
 * $second = new MemoryCacheStrategy();
 * $result = new DiscoveryResult();
 * $second->set('scan', $result);
 * assert(new ChainCacheStrategy($first, $second)->get('scan') === $result);
 * assert($first->get('scan') === $result);
 * ```
 *
 * @api
 */
final readonly class ChainCacheStrategy implements CacheStrategy
{
    /** @var array<CacheStrategy> */
    private array $tiers;

    public function __construct(CacheStrategy ...$tiers)
    {
        $this->tiers = $tiers;
    }

    public function get(string $key): ?DiscoveryResult
    {
        foreach ($this->tiers as $index => $tier) {
            $result = $tier->get($key);
            if ($result !== null) {
                // Promote to earlier tiers
                for ($i = 0; $i < $index; $i++) {
                    $this->tiers[$i]->set($key, $result);
                }
                return $result;
            }
        }

        return null;
    }

    public function set(string $key, DiscoveryResult $result, int $ttl = 3600): void
    {
        foreach ($this->tiers as $tier) {
            $tier->set(key: $key, result: $result, ttl: $ttl);
        }
    }

    public function delete(string $key): void
    {
        foreach ($this->tiers as $tier) {
            $tier->delete($key);
        }
    }

    public function clear(): void
    {
        foreach ($this->tiers as $tier) {
            $tier->clear();
        }
    }

    public function has(string $key): bool
    {
        foreach ($this->tiers as $tier) {
            if ($tier->has($key)) {
                return true;
            }
        }

        return false;
    }
}
