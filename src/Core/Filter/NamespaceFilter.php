<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Filter;

use KaririCode\ClassDiscovery\Contract\ClassFilter;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;

/**
 * Keeps classes under a namespace prefix, sub-namespaces included — scoping a
 * scan of a shared tree to one bounded context.
 *
 * The prefix matches whole namespace segments: `App\Domain` keeps
 * `App\Domain` and `App\Domain\Order`, never `App\DomainEvents`. Leading
 * and trailing backslashes are ignored; an empty prefix keeps every class.
 *
 * Preconditions: Supply a namespace prefix without relying on raw lexical prefix matches; empty accepts all namespaces.
 *
 * Thread-safety: Readonly predicate is safe to share.
 *
 * Side effects: None; compares namespace at a separator boundary.
 *
 * References: SPEC-001; ADR-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Filter\NamespaceFilter;
 *
 * $scanner->addFilter(new NamespaceFilter('App\\Domain')); // App\Domain and below
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Filter\NamespaceFilter;
 * use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
 * $metadata = new ClassMetadata(name: 'App\\Orders\\Order', filePath: '/app/Order.php', namespace: 'App\\Orders', shortName: 'Order');
 * assert(new NamespaceFilter('App')->accept($metadata));
 * assert(!new NamespaceFilter('App\\Order')->accept($metadata));
 * ```
 *
 * @api
 */
final readonly class NamespaceFilter implements ClassFilter
{
    private string $namespacePrefix;

    public function __construct(string $namespacePrefix)
    {
        $this->namespacePrefix = trim($namespacePrefix, '\\');
    }

    public function accept(ClassMetadata $metadata): bool
    {
        return $this->namespacePrefix === ''
            || $metadata->namespace === $this->namespacePrefix
            || str_starts_with($metadata->namespace, $this->namespacePrefix . '\\');
    }
}
