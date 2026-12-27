<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Result;

use KaririCode\ClassDiscovery\Enum\AttributeTarget;

/**
 * Immutable metadata snapshot of a discovered PHP attribute.
 *
 * Readonly DPO. Captures attribute class, target, arguments,
 * and repeatability without instantiating the attribute.
 *
 * Preconditions: Use an FQCN and native target; previous links point to earlier occurrences on the same element.
 *
 * Thread-safety: Readonly metadata; an optional reflection instance may itself be mutable.
 *
 * Side effects: None; occurrences returns source-order links; token mode has no instantiated attribute.
 *
 * References: ADR-003; ADR-004; ADR-008; ADR-013
 *
 * Example:
 *
 * ```php
 * // illustrative — $metadata comes from your application or an earlier example
 * $route = $metadata->getAttribute(Route::class);
 * $route?->arguments; // resolved in reflection mode; empty in token mode
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Result\AttributeMetadata;
 * use KaririCode\ClassDiscovery\Enum\AttributeTarget;
 * $first = new AttributeMetadata('App\\Tag', AttributeTarget::Class_, arguments: ['one']);
 * $last = new AttributeMetadata('App\\Tag', AttributeTarget::Class_, arguments: ['two'], previous: $first);
 * assert($last->occurrences() === [$first, $last]);
 * ```
 *
 * @api
 */
final readonly class AttributeMetadata
{
    /**
     * @param string          $name         Attribute FQCN
     * @param AttributeTarget $target       Where the attribute was applied
     * @param array<mixed>    $arguments    Constructor arguments (positional + named)
     * @param bool            $isRepeated   Whether attribute appears multiple times
     * @param string|null     $targetName   Name of the annotated element (method/property name)
     * @param object|null     $instance     Attribute instantiated by ReflectionScanner; null in token mode
     *                                      or when it cannot be instantiated (wrong target, failing constructor)
     * @param self|null       $previous     The application before this one on the same element, for a repeated
     *                                      attribute; the maps of the metadata keep the last one (since 3.3.0)
     */
    public function __construct(
        public string $name,
        public AttributeTarget $target,
        public array $arguments = [],
        public bool $isRepeated = false,
        public ?string $targetName = null,
        public ?object $instance = null,
        public ?self $previous = null,
    ) {}

    /**
     * Every application of this attribute on the element, in source order: one
     * unless the attribute is repeated.
     *
     * ```php
     * // illustrative — $method comes from your application or an earlier example
     * foreach ($method->getAttribute(Route::class)?->occurrences() ?? [] as $route) {
     *     $route->arguments; // of each #[Route], in reflection mode
     * }
     * ```
     *
     * @since 3.3.0
     *
     * @return non-empty-list<self>
     */
    public function occurrences(): array
    {
        $occurrences = [$this];

        for ($attribute = $this->previous; $attribute !== null; $attribute = $attribute->previous) {
            $occurrences[] = $attribute;
        }

        return array_reverse($occurrences);
    }
}
