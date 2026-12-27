<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Result;

use KaririCode\ClassDiscovery\Enum\Visibility;

/**
 * Immutable metadata snapshot of a discovered method.
 *
 * Preconditions: Use the declaration name and parameter/attribute maps with their documented keys.
 *
 * Thread-safety: Readonly snapshot; referenced attribute instances retain their own semantics.
 *
 * Side effects: None; lookup reads the method attribute map.
 *
 * References: ADR-003; ADR-008
 *
 * Example:
 *
 * ```php
 * // illustrative — $metadata comes from your application or an earlier example
 * foreach ($metadata->methods as $method) {
 *     if ($method->hasAttribute(Traced::class)) {
 *         // instrument $method->name
 *     }
 * }
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Result\MethodMetadata;
 * $method = new MethodMetadata(name: 'run', returnType: 'void');
 * assert($method->name === 'run' && !$method->hasAttribute('Missing'));
 * ```
 *
 * @api
 */
final readonly class MethodMetadata
{
    /**
     * @param string                           $name        Method name
     * @param Visibility                           $visibility
     * @param bool                             $isStatic    Whether method is static
     * @param bool                             $isAbstract  Whether method is abstract
     * @param string|null                      $returnType  Return type declaration
     * @param array<string, AttributeMetadata> $attributes  Method-level attributes keyed by FQCN
     * @param array<string, string>            $parameters  Parameter names to type hints
     */
    public function __construct(
        public string $name,
        public Visibility $visibility = Visibility::Public,
        public bool $isStatic = false,
        public bool $isAbstract = false,
        public ?string $returnType = null,
        public array $attributes = [],
        public array $parameters = [],
    ) {}

    public function hasAttribute(string $attributeClass): bool
    {
        return isset($this->attributes[$attributeClass]);
    }

    public function getAttribute(string $attributeClass): ?AttributeMetadata
    {
        return $this->attributes[$attributeClass] ?? null;
    }
}
