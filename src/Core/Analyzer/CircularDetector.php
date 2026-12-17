<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Analyzer;

use KaririCode\ClassDiscovery\Contract\DiscoveryResult;
use KaririCode\ClassDiscovery\Exception\CircularDependencyException;

/**
 * Specialized circular dependency detector with reporting.
 *
 * Wraps DependencyAnalyzer with formatted output and optional
 * exception throwing on detection.
 *
 * ```php
 * // illustrative — $result comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Analyzer\CircularDetector;
 * use KaririCode\ClassDiscovery\Core\Analyzer\DependencyAnalyzer;
 *
 * $detector = new CircularDetector(new DependencyAnalyzer(), throwOnDetection: true);
 * $detector->check($result); // CircularDependencyException (8730) when a cycle exists
 * ```
 *
 * @api
 */
final readonly class CircularDetector
{
    public function __construct(
        private DependencyAnalyzer $analyzer,
        private bool $throwOnDetection = false,
    ) {}

    /**
     * Check for circular dependencies and optionally throw.
     *
     *
     * @throws CircularDependencyException When configured to throw and a cycle exists
     */
    /**
     * @return list<DependencyCycle>
     */
    public function check(DiscoveryResult $result): array
    {
        $graph = $this->analyzer->buildGraph($result);
        $cycles = $this->analyzer->detectCircularDependencies($graph);

        if ($cycles !== [] && $this->throwOnDetection) {
            throw CircularDependencyException::chain(implode('; ', array_map(
                static fn(DependencyCycle $cycle): string => $cycle->chain(),
                $cycles,
            )));
        }

        return $cycles;
    }
}
