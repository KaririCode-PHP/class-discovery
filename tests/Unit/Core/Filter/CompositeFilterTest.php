<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Filter;

use KaririCode\ClassDiscovery\Core\Filter\{CompositeFilter, InterfaceFilter, NamespaceFilter, StructuralFilter};
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CompositeFilterTest extends TestCase
{
    use MetadataFactory;

    // NOTE: $requireAll is the first constructor parameter followed by a
    // variadic ...$filters. PHP forbids positional arguments after a named
    // one, so $requireAll must be passed positionally when filters follow.

    #[Test]
    public function orLogicAnyFilterPasses(): void
    {
        $meta = self::createClassMetadata(isFinal: true, namespace: 'App\\Service');

        $filter = new CompositeFilter(
            false,
            new NamespaceFilter('App\\Controller'),  // Fails
            new StructuralFilter(isFinal: true),      // Passes
        );

        self::assertTrue($filter->accept($meta));
    }

    #[Test]
    public function orLogicNonePass(): void
    {
        $meta = self::createClassMetadata(isFinal: false, namespace: 'App\\Service');

        $filter = new CompositeFilter(
            false,
            new NamespaceFilter('App\\Controller'),
            new StructuralFilter(isFinal: true),
        );

        self::assertFalse($filter->accept($meta));
    }

    #[Test]
    public function andLogicAllMustPass(): void
    {
        $meta = self::createClassMetadata(
            isFinal: true,
            namespace: 'App\\Controller',
            interfaces: ['Countable'],
        );

        $filter = new CompositeFilter(
            true,
            new NamespaceFilter('App\\Controller'),
            new StructuralFilter(isFinal: true),
            new InterfaceFilter('Countable'),
        );

        self::assertTrue($filter->accept($meta));
    }

    #[Test]
    public function andLogicOneFailsRejects(): void
    {
        $meta = self::createClassMetadata(
            isFinal: true,
            namespace: 'App\\Controller',
            interfaces: [],
        );

        $filter = new CompositeFilter(
            true,
            new NamespaceFilter('App\\Controller'),
            new InterfaceFilter('Countable'),  // Fails
        );

        self::assertFalse($filter->accept($meta));
    }

    #[Test]
    public function emptyFiltersAcceptAll(): void
    {
        $orFilter = new CompositeFilter(false);
        $andFilter = new CompositeFilter(true);

        $meta = self::createClassMetadata();

        self::assertTrue($orFilter->accept($meta));
        self::assertTrue($andFilter->accept($meta));
    }

    #[Test]
    public function anyAcceptsWhenOneFilterAccepts(): void
    {
        $filter = CompositeFilter::any(
            new NamespaceFilter('App\\Controller'),
            new StructuralFilter(isFinal: true),
        );

        self::assertTrue($filter->accept(self::createClassMetadata(isFinal: true, namespace: 'App\\Service')));
        self::assertFalse($filter->accept(self::createClassMetadata(isFinal: false, namespace: 'App\\Service')));
    }

    #[Test]
    public function allRejectsWhenOneFilterRejects(): void
    {
        $filter = CompositeFilter::all(
            new NamespaceFilter('App\\Controller'),
            new StructuralFilter(isFinal: true),
        );

        self::assertTrue($filter->accept(self::createClassMetadata(isFinal: true, namespace: 'App\\Controller')));
        self::assertFalse($filter->accept(self::createClassMetadata(isFinal: false, namespace: 'App\\Controller')));
    }

    #[Test]
    public function namedConstructorsEqualTheConstructor(): void
    {
        $namespace = new NamespaceFilter('App\\Controller');
        $final = new StructuralFilter(isFinal: true);

        self::assertEquals(new CompositeFilter(false, $namespace, $final), CompositeFilter::any($namespace, $final));
        self::assertEquals(new CompositeFilter(true, $namespace, $final), CompositeFilter::all($namespace, $final));
        self::assertTrue(CompositeFilter::any()->accept(self::createClassMetadata()));
        self::assertTrue(CompositeFilter::all()->accept(self::createClassMetadata()));
    }

    #[Test]
    public function aTextIsRefusedAsTheFiltersTogetherWouldRefuseIt(): void
    {
        $one = new InterfaceFilter('One');
        $two = new InterfaceFilter('Two');
        $unknown = new StructuralFilter(isFinal: true);

        self::assertTrue(CompositeFilter::any($one, $two)->mayAccept('implements One'));
        self::assertFalse(CompositeFilter::any($one, $two)->mayAccept('implements Three'));
        self::assertTrue(CompositeFilter::any($one, $unknown)->mayAccept('implements Three'), 'the other filter reads no text');
        self::assertTrue(CompositeFilter::all($one, $unknown)->mayAccept('implements One'));
        self::assertFalse(CompositeFilter::all($one, $two)->mayAccept('implements One'));
        self::assertTrue(new CompositeFilter()->mayAccept('class A {}'), 'without filters every class is accepted');
    }
}
