<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Integration;

use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
use KaririCode\ClassDiscovery\Core\Filter\StructuralFilter;
use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner;
use KaririCode\ClassDiscovery\Tests\Fixture\SampleAttribute;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Token mode resolves `use` imports: the fixtures write `#[SampleAttribute]`,
 * which is recorded — and matched — as its FQCN, like in reflection mode.
 */
final class AttributeScannerIntegrationTest extends TestCase
{
    use FixturePaths;

    private AttributeScanner $scanner;

    protected function setUp(): void
    {
        $this->scanner = new AttributeScanner();
    }

    #[Test]
    public function plainScanDiscoversEveryFixture(): void
    {
        self::assertCount(12, $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function scanForAttributeFindsOnlyAnnotatedClasses(): void
    {
        $result = $this->scanner->scanForAttribute(self::fixtureClass('SampleAttribute'), [self::fixturePath()]);

        self::assertSame([self::fixtureClass('AttributedClass')], array_keys($result->getClasses()));
    }

    #[Test]
    public function scanForAttributesUsesOrSemantics(): void
    {
        $result = $this->scanner->scanForAttributes([self::fixtureClass('SampleAttribute'), 'Attribute'], [self::fixturePath()]);

        // AttributedClass carries SampleAttribute; the three attribute classes carry #[Attribute].
        self::assertCount(4, $result);
    }

    #[Test]
    public function unknownAttributeFindsNothing(): void
    {
        self::assertCount(0, $this->scanner->scanForAttribute('TotallyAbsentAttribute', [self::fixturePath()]));
    }

    #[Test]
    public function attributeOfOneCallNeverNarrowsTheNext(): void
    {
        // Regression (SRC-002): filters used to accumulate, so the second call required BOTH attributes.
        $this->scanner->scanForAttribute('TotallyAbsentAttribute', [self::fixturePath()]);

        self::assertCount(1, $this->scanner->scanForAttribute(self::fixtureClass('SampleAttribute'), [self::fixturePath()]));
    }

    #[Test]
    public function persistentFiltersCombineWithTheCallFilter(): void
    {
        $this->scanner->addFilter(new StructuralFilter(isFinal: true));

        // Every #[Attribute] class is final; AttributedClass (SampleAttribute) is not.
        self::assertCount(3, $this->scanner->scanForAttributes([self::fixtureClass('SampleAttribute'), 'Attribute'], [self::fixturePath()]));
    }

    #[Test]
    public function differentAttributesNeverShareACacheEntry(): void
    {
        // Regression: the cache key used only filter class names, so AttributeFilter('A')
        // and AttributeFilter('B') collided in a shared cache.
        $this->scanner->setCacheStrategy(new MemoryCacheStrategy());

        self::assertCount(1, $this->scanner->scanForAttribute(self::fixtureClass('SampleAttribute'), [self::fixturePath()]));
        self::assertCount(3, $this->scanner->scanForAttribute('Attribute', [self::fixturePath()]));
    }

    #[Test]
    public function clearCacheWithoutACacheIsANoOp(): void
    {
        $this->scanner->clearCache();

        self::assertCount(12, $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function discoverReturnsTheFqcnsOfAnnotatedClasses(): void
    {
        self::assertSame(
            [self::fixtureClass('AttributedClass')],
            $this->scanner->discover(self::fixtureClass('SampleAttribute'), [self::fixturePath()]),
        );
    }

    #[Test]
    public function discoverServesAsTheTypedClosureObservabilityConsumes(): void
    {
        // KC Observability: 'discovery' => $scanner->discover(...), called with Traced::class-style FQCNs
        $finder = $this->scanner->discover(...);

        self::assertSame([self::fixtureClass('AttributedClass')], $finder(SampleAttribute::class, [self::fixturePath()]));
    }

    #[Test]
    public function clearCacheEmptiesTheConfiguredCache(): void
    {
        $this->scanner->setCacheStrategy(new MemoryCacheStrategy());
        $first = $this->scanner->scan([self::fixturePath()]);
        self::assertSame($first, $this->scanner->scan([self::fixturePath()]), 'served from the cache');

        $this->scanner->clearCache();

        self::assertNotSame($first, $this->scanner->scan([self::fixturePath()]));
    }
}
