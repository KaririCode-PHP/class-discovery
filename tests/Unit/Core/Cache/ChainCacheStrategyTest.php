<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Cache;

use KaririCode\ClassDiscovery\Core\Cache\{ChainCacheStrategy, MemoryCacheStrategy};
use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ChainCacheStrategyTest extends TestCase
{
    use MetadataFactory;

    #[Test]
    public function getPromotesToEarlierTier(): void
    {
        $l1 = new MemoryCacheStrategy();
        $l2 = new MemoryCacheStrategy();
        $chain = new ChainCacheStrategy($l1, $l2);

        $result = new DiscoveryResult(
            ['App\\A' => self::createClassMetadata(name: 'App\\A')],
        );

        // Seed L2 only
        $l2->set('key', $result);

        // L1 miss → L2 hit → promotes to L1
        $cached = $chain->get('key');
        self::assertNotNull($cached);

        // Now L1 should have it
        self::assertNotNull($l1->get('key'));
    }

    #[Test]
    public function getReturnsNullWhenAllMiss(): void
    {
        $chain = new ChainCacheStrategy(
            new MemoryCacheStrategy(),
            new MemoryCacheStrategy(),
        );

        self::assertNull($chain->get('missing'));
    }

    #[Test]
    public function setWritesToAllTiers(): void
    {
        $l1 = new MemoryCacheStrategy();
        $l2 = new MemoryCacheStrategy();
        $chain = new ChainCacheStrategy($l1, $l2);

        $result = new DiscoveryResult();
        $chain->set('key', $result);

        self::assertTrue($l1->has('key'));
        self::assertTrue($l2->has('key'));
    }

    #[Test]
    public function deleteRemovesFromAllTiers(): void
    {
        $l1 = new MemoryCacheStrategy();
        $l2 = new MemoryCacheStrategy();
        $chain = new ChainCacheStrategy($l1, $l2);

        $chain->set('key', new DiscoveryResult());
        $chain->delete('key');

        self::assertFalse($l1->has('key'));
        self::assertFalse($l2->has('key'));
    }

    #[Test]
    public function clearClearsAllTiers(): void
    {
        $l1 = new MemoryCacheStrategy();
        $l2 = new MemoryCacheStrategy();
        $chain = new ChainCacheStrategy($l1, $l2);

        $chain->set('a', new DiscoveryResult());
        $chain->clear();

        self::assertFalse($l1->has('a'));
        self::assertFalse($l2->has('a'));
    }

    #[Test]
    public function hasChecksAllTiers(): void
    {
        $l1 = new MemoryCacheStrategy();
        $l2 = new MemoryCacheStrategy();
        $chain = new ChainCacheStrategy($l1, $l2);

        $l2->set('key', new DiscoveryResult());

        self::assertTrue($chain->has('key'));
        self::assertFalse($chain->has('other'));
    }
}
