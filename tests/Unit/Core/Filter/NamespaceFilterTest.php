<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Filter;

use KaririCode\ClassDiscovery\Core\Filter\NamespaceFilter;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use PHPUnit\Framework\TestCase;

final class NamespaceFilterTest extends TestCase
{
    use MetadataFactory;

    public function testAcceptsMatchingPrefix(): void
    {
        $meta = self::createClassMetadata(namespace: 'App\\Controller');
        $filter = new NamespaceFilter('App\\Controller');

        self::assertTrue($filter->accept($meta));
    }

    public function testAcceptsSubNamespace(): void
    {
        $meta = self::createClassMetadata(namespace: 'App\\Controller\\Admin');
        $filter = new NamespaceFilter('App\\Controller');

        self::assertTrue($filter->accept($meta));
    }

    public function testRejectsNonMatchingPrefix(): void
    {
        $meta = self::createClassMetadata(namespace: 'App\\Service');
        $filter = new NamespaceFilter('App\\Controller');

        self::assertFalse($filter->accept($meta));
    }

    public function testRootNamespaceMatchesAll(): void
    {
        $meta = self::createClassMetadata(namespace: 'App\\Any\\Deep');
        $filter = new NamespaceFilter('App');

        self::assertTrue($filter->accept($meta));
    }

    public function testRejectsSiblingNamespaceSharingThePrefix(): void
    {
        $filter = new NamespaceFilter('App\\Domain');

        self::assertFalse($filter->accept(self::createClassMetadata(namespace: 'App\\DomainEvents')));
        self::assertFalse($filter->accept(self::createClassMetadata(namespace: 'App\\DomainEvents\\Order')));
    }

    public function testLeadingAndTrailingSeparatorsAreIgnored(): void
    {
        foreach (['\\App\\Domain', 'App\\Domain\\', '\\App\\Domain\\'] as $prefix) {
            $filter = new NamespaceFilter($prefix);

            self::assertTrue($filter->accept(self::createClassMetadata(namespace: 'App\\Domain')), $prefix);
            self::assertTrue($filter->accept(self::createClassMetadata(namespace: 'App\\Domain\\Order')), $prefix);
            self::assertFalse($filter->accept(self::createClassMetadata(namespace: 'App\\DomainEvents')), $prefix);
        }
    }

    public function testEmptyPrefixKeepsEveryClass(): void
    {
        foreach (['', '\\'] as $prefix) {
            $filter = new NamespaceFilter($prefix);

            self::assertTrue($filter->accept(self::createClassMetadata(namespace: 'App\\Domain')), $prefix);
            self::assertTrue($filter->accept(self::createClassMetadata(namespace: '')), $prefix);
        }
    }

    public function testGlobalNamespaceIsOutsideANamedPrefix(): void
    {
        self::assertFalse(new NamespaceFilter('App')->accept(self::createClassMetadata(namespace: '')));
    }
}
