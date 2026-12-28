<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Analyzer;

/**
 * Who depends on whom among discovered classes: each class mapped to the names
 * it extends, implements, uses as traits or receives in its constructor.
 * Edges may point at classes outside the scan (vendor types); only edges
 * between nodes of the graph can close a cycle.
 *
 * Preconditions: Map class FQCNs to their outgoing dependency lists; names outside the graph have no recorded edges.
 *
 * Thread-safety: Readonly graph can be shared without changing edges.
 *
 * Side effects: None; queries return the existing edge lists.
 *
 * References: ADR-003; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $result comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Analyzer\DependencyAnalyzer;
 *
 * $graph = new DependencyAnalyzer()->buildGraph($result);
 * $graph->dependenciesOf(OrderService::class); // ['App\Repository\OrderRepository', ...]
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Analyzer\DependencyGraph;
 * $graph = new DependencyGraph(['A' => ['B'], 'B' => []]);
 * assert($graph->dependenciesOf('A') === ['B'] && !$graph->contains('C'));
 * ```
 *
 * @api
 */
final readonly class DependencyGraph
{
    /**
     * @param array<string, list<string>> $edges FQCN => names it depends on
     */
    public function __construct(
        public array $edges,
    ) {}

    /**
     * @return list<string> Empty for a class outside the graph
     */
    public function dependenciesOf(string $class): array
    {
        return $this->edges[$class] ?? [];
    }

    public function contains(string $class): bool
    {
        return isset($this->edges[$class]);
    }
}
