<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Cache;

use Psr\Clock\ClockInterface;

/**
 * Wall-clock time for cache expiry. The caches take any PSR-20 clock, so
 * expiry is testable with a settable clock and shared with the application's.
 *
 * Preconditions: Use when cache expiry should follow the current system clock; inject a controlled clock for tests.
 *
 * Thread-safety: No mutable clock state in this adapter.
 *
 * Side effects: Reads current time and returns a new DateTimeImmutable.
 *
 * References: ADR-006; Specification §19.2
 *
 * Example:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Cache\SystemClock;
 *
 * $cache = new MemoryCacheStrategy(new SystemClock());
 * ```
 *
 * @api
 */
final readonly class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
