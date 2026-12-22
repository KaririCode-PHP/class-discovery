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
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Filter\InterfaceFilter;
 *
 * $scanner->addFilter(new InterfaceFilter(EventSubscriber::class));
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
