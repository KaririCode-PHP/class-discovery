<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Cache;

use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use KaririCode\ClassDiscovery\Tests\Support\SettableClock;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MemoryCacheStrategyTest extends TestCase
{
    use MetadataFactory;

    private MemoryCacheStrategy $cache;

    protected function setUp(): void
    {
        $this->cache = new MemoryCacheStrategy();
    }

    #[Test]
    public function getReturnsNullForMissingKey(): void
    {
        self::assertNull($this->cache->get('nonexistent'));
    }

    #[Test]
    public function setAndGet(): void
    {
        $result = new DiscoveryResult(
            ['App\\A' => self::createClassMetadata(name: 'App\\A')],
        );

        $this->cache->set('scan-1', $result);

        self::assertSame($result, $this->cache->get('scan-1'));
    }

    #[Test]
    public function hasTellsWhetherAKeyHoldsAResult(): void
    {
        self::assertFalse($this->cache->has('key'));

        $this->cache->set('key', new DiscoveryResult());

        self::assertTrue($this->cache->has('key'));
    }

    #[Test]
    public function deleteForgetsTheResultOfAKey(): void
    {
        $this->cache->set('key', new DiscoveryResult());
        $this->cache->delete('key');

        self::assertFalse($this->cache->has('key'));
        self::assertNull($this->cache->get('key'));
    }

    #[Test]
    public function clearForgetsEveryResult(): void
    {
        $this->cache->set('a', new DiscoveryResult());
        $this->cache->set('b', new DiscoveryResult());
        $this->cache->clear();

        self::assertFalse($this->cache->has('a'));
        self::assertFalse($this->cache->has('b'));
    }

    #[Test]
    public function entryWithinItsTtlIsServed(): void
    {
        $result = new DiscoveryResult();
        $this->cache->set('ttl-key', $result, 3600);

        self::assertSame($result, $this->cache->get('ttl-key'));
    }

    #[Test]
    public function nonPositiveTtlMeansNoExpiry(): void
    {
        $result = new DiscoveryResult();
        $this->cache->set('forever', $result, 0);

        self::assertSame($result, $this->cache->get('forever'));
        self::assertTrue($this->cache->has('forever'));
    }

    #[Test]
    public function overwriteExistingKey(): void
    {
        $resultA = new DiscoveryResult([], [], 1.0);
        $resultB = new DiscoveryResult([], [], 2.0);

        $this->cache->set('key', $resultA);
        $this->cache->set('key', $resultB);

        $cached = $this->cache->get('key');
        self::assertSame(2.0, $cached?->getScanDuration());
    }

    #[Test]
    public function entryIsServedUntilItsTtlElapsesThenPurged(): void
    {
        $clock = new SettableClock();
        $cache = new MemoryCacheStrategy($clock);
        $cache->set('k', new DiscoveryResult(), 60);

        $clock->advance(60);
        self::assertNotNull($cache->get('k'), 'still valid at exactly the TTL');

        $clock->advance(1);
        self::assertNull($cache->get('k'));
        self::assertFalse($cache->has('k'));
    }

    #[Test]
    public function zeroTtlNeverExpires(): void
    {
        $clock = new SettableClock();
        $cache = new MemoryCacheStrategy($clock);
        $cache->set('k', new DiscoveryResult(), 0);

        $clock->advance(10 * 365 * 24 * 3600);
        self::assertNotNull($cache->get('k'));
    }
}
