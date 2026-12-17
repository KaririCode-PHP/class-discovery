<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Analyzer;

/**
 * One circular dependency: the path from a class back to itself, the first
 * class repeated at the end (`[A, B, A]`; a self-dependency is `[A, A]`).
 *
 * ```php
 * // illustrative — $detector comes from your application or an earlier example
 * foreach ($detector->check($result) as $cycle) {
 *     echo $cycle->chain(); // App\A → App\B → App\A
 * }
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
