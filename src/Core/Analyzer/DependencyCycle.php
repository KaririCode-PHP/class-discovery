<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Analyzer;

/**
 * One circular dependency: the path from a class back to itself, the first
 * class repeated at the end (`[A, B, A]`; a self-dependency is `[A, A]`).
 *
 * Preconditions: Supply the ordered path including the closing class again if representing a closed cycle.
 *
 * Thread-safety: Readonly path can be shared.
 *
 * Side effects: None; chain formats the stored path for diagnostics.
 *
 * References: ADR-003; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $detector comes from your application or an earlier example
 * foreach ($detector->check($result) as $cycle) {
 *     echo $cycle->chain(); // App\A → App\B → App\A
 * }
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Analyzer\DependencyCycle;
 * $cycle = new DependencyCycle(['A', 'B', 'A']);
 * assert($cycle->chain() === 'A → B → A');
 * ```
 *
 * @api
 */
final readonly class DependencyCycle
{
    /**
     * @param list<string> $path
     */
    public function __construct(
        public array $path,
    ) {}

    public function chain(): string
    {
        return implode(' → ', $this->path);
    }
}
