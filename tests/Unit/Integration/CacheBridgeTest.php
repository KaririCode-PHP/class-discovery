<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Integration;

use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
use KaririCode\ClassDiscovery\Integration\CacheBridge;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use KaririCode\ClassDiscovery\Tests\Support\InMemorySimpleCache;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CacheBridgeTest extends TestCase
{
    use MetadataFactory;

    private InMemorySimpleCache $psr16;

    protected function setUp(): void
    {
        $this->psr16 = new InMemorySimpleCache();
    }

    #[Test]
    public function roundTripThroughPrefixedKey(): void
    {
        $bridge = new CacheBridge($this->psr16, 'test_');
        $bridge->set('scan', new DiscoveryResult(['App\\A' => self::createClassMetadata(name: 'App\\A')]));

        self::assertTrue($this->psr16->has('test_scan'));
        self::assertTrue($bridge->get('scan')?->hasClass('App\\A'));
    }

    #[Test]
    public function foreignValueUnderTheKeyIsAMiss(): void
    {
        $this->psr16->set('test_key', 'not-a-result');

        self::assertNull(new CacheBridge($this->psr16, 'test_')->get('key'));
    }

    #[Test]
    public function hasDeleteAndClear(): void
    {
        $bridge = new CacheBridge($this->psr16, 'pfx_');
        $bridge->set('a', new DiscoveryResult());
        $bridge->set('b', new DiscoveryResult());

        self::assertTrue($bridge->has('a'));
        $bridge->delete('a');
        self::assertFalse($bridge->has('a'));

        $bridge->clear();
        self::assertFalse($bridge->has('b'));
    }

    #[Test]
    public function defaultPrefix(): void
    {
        new CacheBridge($this->psr16)->set('key', new DiscoveryResult());

        self::assertTrue($this->psr16->has('kc_discovery_key'));
    }

    #[Test]
    public function positiveTtlIsForwardedAndNonPositiveMeansNoExpiry(): void
    {
        $bridge = new CacheBridge($this->psr16);

        $bridge->set('a', new DiscoveryResult(), 120);
        self::assertSame(120, $this->psr16->lastTtl);

        $bridge->set('b', new DiscoveryResult(), 0);
        self::assertNull($this->psr16->lastTtl);
    }

    #[Test]
    public function anEntryWithoutATtlLivesAnHour(): void
    {
        new CacheBridge($this->psr16)->set('a', new DiscoveryResult());

        self::assertSame(3600, $this->psr16->lastTtl);
    }
}
