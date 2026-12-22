<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Filter;

use KaririCode\ClassDiscovery\Core\Filter\AttributeFilter;
use KaririCode\ClassDiscovery\Core\Result\{AttributeMetadata, MethodMetadata, PropertyMetadata};
use KaririCode\ClassDiscovery\Enum\AttributeTarget;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AttributeFilterTest extends TestCase
{
    use MetadataFactory;

    #[Test]
    public function acceptsClassWithMatchingClassAttribute(): void
    {
        $attr = self::createAttributeMetadata(name: 'App\\Route');
        $meta = self::createClassMetadata(attributes: ['App\\Route' => $attr]);

        $filter = new AttributeFilter('App\\Route');

        self::assertTrue($filter->accept($meta));
    }

    #[Test]
    public function rejectsClassWithoutMatchingAttribute(): void
    {
        $meta = self::createClassMetadata(attributes: []);

        $filter = new AttributeFilter('App\\Route');

        self::assertFalse($filter->accept($meta));
    }

    #[Test]
    public function acceptsClassWithMatchingMethodAttribute(): void
    {
        $attr = new AttributeMetadata(name: 'App\\Route', target: AttributeTarget::Method);
        $method = new MethodMetadata(name: 'index', attributes: ['App\\Route' => $attr]);
        $meta = self::createClassMetadata(methods: ['index' => $method]);

        $filter = new AttributeFilter('App\\Route');

        self::assertTrue($filter->accept($meta));
    }

    #[Test]
    public function acceptsClassWithMatchingPropertyAttribute(): void
    {
        $attr = new AttributeMetadata(name: 'App\\Column', target: AttributeTarget::Property);
        $prop = new PropertyMetadata(name: 'field', attributes: ['App\\Column' => $attr]);
        $meta = self::createClassMetadata(properties: ['field' => $prop]);

        $filter = new AttributeFilter('App\\Column');

        self::assertTrue($filter->accept($meta));
    }

    #[Test]
    public function multipleAttributesOrLogic(): void
    {
        $attr = self::createAttributeMetadata(name: 'App\\Route');
        $meta = self::createClassMetadata(attributes: ['App\\Route' => $attr]);

        // Has Route but not Command — OR logic should pass
        $filter = new AttributeFilter('App\\Route', 'App\\Command');

        self::assertTrue($filter->accept($meta));
    }

    #[Test]
    public function multipleAttributesNoneMatch(): void
    {
        $meta = self::createClassMetadata(attributes: []);

        $filter = new AttributeFilter('App\\Route', 'App\\Command');

        self::assertFalse($filter->accept($meta));
    }

    #[Test]
    public function aTextWithoutTheAttributeCannotBeAccepted(): void
    {
        $filter = new AttributeFilter('App\\Route', 'Command');

        self::assertTrue($filter->mayAccept('#[Route] class A {}'));
        self::assertTrue($filter->mayAccept('use App\\Route as R; #[R] class A {}'));
        self::assertTrue($filter->mayAccept('#[Command] class A {}'));
        self::assertFalse($filter->mayAccept('new Route(); class A {}'), 'no attribute at all');
        self::assertFalse($filter->mayAccept('#[App\\Other] class A {}'));
        self::assertFalse(new AttributeFilter()->mayAccept('#[Route] class A {}'), 'accept() refuses every class too');
    }
}
