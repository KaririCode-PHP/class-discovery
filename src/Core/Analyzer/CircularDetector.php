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
 * Preconditions: Supply a dependency analyzer and intentionally choose whether a detected cycle throws.
 *
 * Thread-safety: The configured detector does not mutate the input graph; sharing follows its analyzer.
 *
 * Side effects: Checks discovered metadata and optionally throws a circular-dependency failure.
 *
 * References: ADR-003; ADR-011; SPEC-001
 *
 * Example:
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
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Analyzer\CircularDetector;
 * use KaririCode\ClassDiscovery\Core\Analyzer\DependencyAnalyzer;
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
 * $detector = new CircularDetector(new DependencyAnalyzer());
 * assert($detector->check(new DiscoveryResult()) === []);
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
            throw CircularDependencyException::among(...$cycles);
        }

        return $cycles;
    }
}
