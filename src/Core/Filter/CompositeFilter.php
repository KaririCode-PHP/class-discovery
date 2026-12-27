<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Filter;

use KaririCode\ClassDiscovery\Contract\ClassFilter;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;

/**
 * Combines multiple filters with configurable logic (AND/OR).
 *
 * Default: OR logic (any filter passes). When $requireAll is true: AND logic.
 * any() and all() name the two cases; with no filters, both accept every class.
 *
 * Preconditions: Choose AND via all or OR via any; empty composition accepts the input.
 *
 * Thread-safety: Sharing requires each underlying filter to be safe for concurrent use.
 *
 * Side effects: Invokes constituent predicates; source prefilter cannot reject an unknown filter solely for lacking source support.
 *
 * References: ADR-005; ADR-013
 *
 * Example:
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Filter\CompositeFilter;
 * use KaririCode\ClassDiscovery\Core\Filter\NamespaceFilter;
 * use KaririCode\ClassDiscovery\Core\Filter\StructuralFilter;
 *
 * $scanner->addFilter(CompositeFilter::all(
 *     new NamespaceFilter('App\Http'),
 *     new StructuralFilter(isFinal: true),
 * ));
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Filter\CompositeFilter;
 * use KaririCode\ClassDiscovery\Core\Filter\NamespaceFilter;
 * use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
 * $metadata = new ClassMetadata(name: 'App\\Order', filePath: '/app/Order.php', namespace: 'App', shortName: 'Order');
 * assert(CompositeFilter::any(new NamespaceFilter('Other'), new NamespaceFilter('App'))->accept($metadata));
 * assert(!CompositeFilter::all(new NamespaceFilter('Other'), new NamespaceFilter('App'))->accept($metadata));
 * ```
 *
 * @api
 */
final readonly class CompositeFilter implements SourceFilter
{
    /** @var array<ClassFilter> */
    private array $filters;

    public function __construct(
        private bool $requireAll = false,
        ClassFilter ...$filters,
    ) {
        $this->filters = $filters;
    }

    /** Accepts a class when at least one of the filters accepts it (OR). */
    public static function any(ClassFilter ...$filters): self
    {
        return new self(false, ...$filters);
    }

    /** Accepts a class when every filter accepts it (AND). */
    public static function all(ClassFilter ...$filters): self
    {
        return new self(true, ...$filters);
    }

    #[\Override]
    public function mayAccept(string $source): bool
    {
        $may = static fn(ClassFilter $filter): bool => !$filter instanceof SourceFilter || $filter->mayAccept($source);

        return $this->filters === [] || ($this->requireAll ? array_all($this->filters, $may) : array_any($this->filters, $may));
    }

    public function accept(ClassMetadata $metadata): bool
    {
        if ($this->filters === []) {
            return true;
        }

        foreach ($this->filters as $filter) {
            $passes = $filter->accept($metadata);

            if ($this->requireAll && !$passes) {
                return false;
            }

            if (!$this->requireAll && $passes) {
                return true;
            }
        }

        return $this->requireAll;
    }
}
