<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Scanner;

use KaririCode\ClassDiscovery\Contract\ClassFilter;
use KaririCode\ClassDiscovery\Core\Filter\AttributeFilter;
use KaririCode\ClassDiscovery\Core\Filter\NamespaceFilter;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Scanner\ScanCacheKey;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ScanCacheKeyTest extends TestCase
{
    #[Test]
    public function sameRequestSameKey(): void
    {
        self::assertSame(
            ScanCacheKey::of('S', [__DIR__], [new AttributeFilter('A')])->value,
            ScanCacheKey::of('S', [__DIR__], [new AttributeFilter('A')])->value,
        );
    }

    #[Test]
    public function aResultCachedBeforeTheMetadataChangedIsNotServed(): void
    {
        self::assertNotSame(hash('xxh128', "S\0" . __DIR__), ScanCacheKey::of('S', [__DIR__], [])->value, 'the key of 3.2');
    }

    #[Test]
    public function aResultCachedBeforeSkippedFilesWereReportedIsNotServed(): void
    {
        self::assertNotSame(hash('xxh128', "2\0S\0" . __DIR__), ScanCacheKey::of('S', [__DIR__], [])->value, 'the key of 3.3');
    }

    #[Test]
    public function filterConfigurationParticipates(): void
    {
        self::assertNotSame(
            ScanCacheKey::of('S', [__DIR__], [new AttributeFilter('A')])->value,
            ScanCacheKey::of('S', [__DIR__], [new AttributeFilter('B')])->value,
        );
        self::assertNotSame(
            ScanCacheKey::of('S', [__DIR__], [new NamespaceFilter('App\\A')])->value,
            ScanCacheKey::of('S', [__DIR__], [new NamespaceFilter('App\\B')])->value,
        );
    }

    #[Test]
    public function equivalentNamespacePrefixesShareAKey(): void
    {
        self::assertSame(
            ScanCacheKey::of('S', [__DIR__], [new NamespaceFilter('App\\A')])->value,
            ScanCacheKey::of('S', [__DIR__], [new NamespaceFilter('\\App\\A\\')])->value,
        );
    }

    #[Test]
    public function scannerAndPathsParticipate(): void
    {
        $base = ScanCacheKey::of('S', [__DIR__], [])->value;

        self::assertNotSame($base, ScanCacheKey::of('T', [__DIR__], [])->value);
        self::assertNotSame($base, ScanCacheKey::of('S', [dirname(__DIR__, 2)], [])->value);
        self::assertSame($base, ScanCacheKey::of('S', [__DIR__ . '/../Scanner'], [])->value, 'paths are compared after realpath()');
    }

    #[Test]
    public function nonSerializableFilterNeverProducesAFalseHit(): void
    {
        $closureFilter = static fn(): ClassFilter => new class (static fn(): bool => true) implements ClassFilter {
            /** @param \Closure(): bool $predicate */
            public function __construct(private readonly \Closure $predicate) {}

            public function accept(ClassMetadata $metadata): bool
            {
                return ($this->predicate)();
            }
        };
        $first = $closureFilter();
        $second = $closureFilter();

        self::assertSame(ScanCacheKey::of('S', [], [$first])->value, ScanCacheKey::of('S', [], [$first])->value);
        self::assertNotSame(ScanCacheKey::of('S', [], [$first])->value, ScanCacheKey::of('S', [], [$second])->value);
    }

    #[Test]
    public function unresolvablePathsStillDistinguishRequests(): void
    {
        self::assertNotSame(
            ScanCacheKey::of('S', ['/nonexistent/a'], [])->value,
            ScanCacheKey::of('S', ['/nonexistent/b'], [])->value,
        );
    }

    #[Test]
    public function partBoundariesAreUnambiguous(): void
    {
        self::assertNotSame(
            ScanCacheKey::of('S', ['/nonexistent/ab'], [])->value,
            ScanCacheKey::of('S', ['/nonexistent/a', 'b'], [])->value,
        );
    }
}
