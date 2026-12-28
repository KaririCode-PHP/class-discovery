<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Result;

use KaririCode\ClassDiscovery\Contract\ClassFilter;
use KaririCode\ClassDiscovery\Contract\DiscoveryResult as DiscoveryResultContract;

/**
 * Immutable container for class discovery scan results.
 *
 * All mutation operations return new instances. Thread-safe by design.
 * ARFA 1.3 P1: Immutable State Transformation.
 *
 * Preconditions: Key classes by FQCN and errors by file path; scan duration is in seconds.
 *
 * Thread-safety: Readonly container; sharing nested attribute instances requires their own safety guarantees.
 *
 * Side effects: filter and merge return new snapshots; merge prefers the later result for duplicate string keys.
 *
 * References: ADR-003; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — $result comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Filter\StructuralFilter;
 *
 * $finalOnly = $result->filter(new StructuralFilter(isFinal: true)); // $result is unchanged
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
 * use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
 * $metadata = new ClassMetadata(name: 'App\\Order', filePath: '/app/Order.php', namespace: 'App', shortName: 'Order');
 * $result = new DiscoveryResult(classes: ['App\\Order' => $metadata]);
 * assert($result->count() === 1 && $result->getClass('App\\Order') === $metadata);
 * ```
 *
 * @api
 */
final readonly class DiscoveryResult implements DiscoveryResultContract
{
    /**
     * @param array<string, ClassMetadata> $classes Keyed by FQCN
     * @param array<string, string>        $errors  Keyed by file path or FQCN
     * @param float                        $scanDuration Scan time in seconds
     */
    public function __construct(
        private array $classes = [],
        private array $errors = [],
        public float $scanDuration = 0.0,
    ) {}

    public function getClasses(): array
    {
        return $this->classes;
    }

    public function getClass(string $className): ?ClassMetadata
    {
        return $this->classes[$className] ?? null;
    }

    public function hasClass(string $className): bool
    {
        return isset($this->classes[$className]);
    }

    public function filter(ClassFilter $filter): DiscoveryResultContract
    {
        $filtered = array_filter(
            $this->classes,
            static fn(ClassMetadata $metadata): bool => $filter->accept($metadata),
        );

        return new self(classes: $filtered, errors: $this->errors, scanDuration: $this->scanDuration);
    }

    public function merge(DiscoveryResultContract $other): DiscoveryResultContract
    {
        return new self(
            classes: array_merge($this->classes, $other->getClasses()),
            errors: array_merge($this->errors, $other->getErrors()),
            scanDuration: $this->scanDuration + $other->getScanDuration(),
        );
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getScanDuration(): float
    {
        return $this->scanDuration;
    }

    public function count(): int
    {
        return count($this->classes);
    }

    /**
     * @return \ArrayIterator<string, ClassMetadata>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->classes);
    }
}
