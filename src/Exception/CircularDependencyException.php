<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\ClassDiscovery\Core\Analyzer\DependencyCycle;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Runtime;

/**
 * The discovered classes depend on each other in a cycle.
 *
 * Preconditions: Supply detected cycles to among; each path represents a cycle discovered in the graph.
 *
 * Thread-safety: Each exception reports its own graph analysis.
 *
 * Side effects: Construction reports the cycles; does not alter graph edges.
 *
 * References: ADR-011; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — needs the setup of your application
 * use KaririCode\ClassDiscovery\Exception\CircularDependencyException;
 *
 * throw CircularDependencyException::chain('App\A → App\B → App\A');
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Exception\CircularDependencyException;
 * use KaririCode\ClassDiscovery\Core\Analyzer\DependencyCycle;
 * $cycle = new DependencyCycle(['A', 'B', 'A']);
 * assert(CircularDependencyException::among($cycle)->getCode() === CircularDependencyException::CODE);
 * ```
 *
 * @api
 */
final class CircularDependencyException extends DiscoveryException implements Configuration, Runtime
{
    public const int CODE = 8730;

    /** @var list<DependencyCycle> the cycles found, each from a class back to itself */
    public private(set) array $cycles = [];

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-011).
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    public static function among(DependencyCycle $cycle, DependencyCycle ...$more): self
    {
        $cycles = [$cycle, ...array_values($more)];
        $chains = implode('; ', array_map(static fn(DependencyCycle $found): string => $found->chain(), $cycles));
        $detected = new self(message: "Circular dependency detected: {$chains}", code: self::CODE);
        $detected->cycles = $cycles;

        return $detected;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0; use among(), which keeps the cycles as typed data.
     */
    public static function chain(string $chain): self
    {
        return new self(message: "Circular dependency detected: {$chain}", code: self::CODE);
    }
}
