<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Filter;

use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Scanner\ImportTable;

/**
 * Keeps classes that declare the given interface — the discovery side of
 * "every implementation of X" (subscribers, handlers, plugins). Matches the
 * names the scanner records: FQCNs in both modes; an interface inherited
 * from a parent is visible only in reflection mode.
 *
 * Preconditions: Supply the desired interface FQCN; token-mode metadata cannot infer dynamic runtime relationships.
 *
 * Thread-safety: Readonly predicate is safe to share.
 *
 * Side effects: None; source prefilter is conservative, final decision uses metadata.
 *
 * References: ADR-013; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Filter\InterfaceFilter;
 *
 * $scanner->addFilter(new InterfaceFilter(EventSubscriber::class));
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Filter\InterfaceFilter;
 * use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
 * $metadata = new ClassMetadata(name: 'App\\Order', filePath: '/app/Order.php', namespace: 'App', shortName: 'Order', interfaces: ['App\\Contract']);
 * assert(new InterfaceFilter('App\\Contract')->accept($metadata));
 * assert(!new InterfaceFilter('App\\Unknown')->accept($metadata));
 * ```
 *
 * @api
 */
final readonly class InterfaceFilter implements SourceFilter
{
    public function __construct(
        private string $interfaceName,
    ) {}

    #[\Override]
    public function mayAccept(string $source): bool
    {
        return ImportTable::mayName($source, $this->interfaceName);
    }

    public function accept(ClassMetadata $metadata): bool
    {
        return $metadata->implementsInterface($this->interfaceName);
    }
}
