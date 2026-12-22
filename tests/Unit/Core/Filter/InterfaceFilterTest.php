<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Filter;

use KaririCode\ClassDiscovery\Core\Filter\InterfaceFilter;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class InterfaceFilterTest extends TestCase
{
    use MetadataFactory;

    #[Test]
    public function acceptsClassImplementingInterface(): void
    {
        $meta = self::createClassMetadata(interfaces: ['Countable', 'Stringable']);
        $filter = new InterfaceFilter('Countable');

        self::assertTrue($filter->accept($meta));
    }

    #[Test]
    public function rejectsClassNotImplementingInterface(): void
    {
        $meta = self::createClassMetadata(interfaces: ['Stringable']);
        $filter = new InterfaceFilter('Countable');

        self::assertFalse($filter->accept($meta));
    }

    #[Test]
    public function rejectsClassWithNoInterfaces(): void
    {
        $meta = self::createClassMetadata(interfaces: []);
        $filter = new InterfaceFilter('Countable');

        self::assertFalse($filter->accept($meta));
    }

    #[Test]
    public function aTextWithoutTheInterfaceCannotBeAccepted(): void
    {
        $filter = new InterfaceFilter('App\\Contract\\Handler');

        self::assertTrue($filter->mayAccept('class A implements Contract\\Handler {}'));
        self::assertFalse($filter->mayAccept('class A implements Contract\\Listener {}'));
    }
}
