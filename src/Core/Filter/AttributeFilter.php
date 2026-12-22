<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Filter;

use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Scanner\ImportTable;

/**
 * Filters classes by presence of one or more attributes (OR logic).
 *
 * Checks class-level, method-level, and property-level attributes.
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Filter\AttributeFilter;
 *
 * // accepted when the class, a method or a property carries either attribute
 * $scanner->addFilter(new AttributeFilter(Route::class, Command::class));
 * ```
 *
 * @api
 */
final readonly class AttributeFilter implements SourceFilter
{
    /** @var array<string> */
    private array $attributeClasses;

    public function __construct(string ...$attributeClasses)
    {
        $this->attributeClasses = $attributeClasses;
    }

    #[\Override]
    public function mayAccept(string $source): bool
    {
        return str_contains($source, '#[')
            && array_any($this->attributeClasses, static fn(string $attribute): bool => ImportTable::mayName($source, $attribute));
    }

    public function accept(ClassMetadata $metadata): bool
    {
        foreach ($this->attributeClasses as $attrClass) {
            if ($metadata->hasAttribute($attrClass)) {
                return true;
            }

            foreach ($metadata->methods as $method) {
                if ($method->hasAttribute($attrClass)) {
                    return true;
                }
            }

            foreach ($metadata->properties as $property) {
                if ($property->hasAttribute($attrClass)) {
                    return true;
                }
            }
        }

        return false;
    }
}
