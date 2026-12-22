<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Filter;

use KaririCode\ClassDiscovery\Contract\ClassFilter;

/**
 * A filter that can refuse a file from its text, before FileScanner tokenizes
 * it. The answer has one safe side: true when in doubt, false only when
 * accept() would refuse every type that the text can declare (ADR-013).
 *
 * @internal Implemented by the filters of this package.
 */
interface SourceFilter extends ClassFilter
{
    public function mayAccept(string $source): bool;
}
