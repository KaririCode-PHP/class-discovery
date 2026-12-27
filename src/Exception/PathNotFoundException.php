<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\NotFound;

/**
 * A scan path that does not exist on disk.
 *
 * Preconditions: Use at with the path whose absence was detected by the scanner.
 *
 * Thread-safety: A failure belongs to its scan, not a shared mutable registry.
 *
 * Side effects: Creates the diagnostic without reading the filesystem.
 *
 * References: ADR-011; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — reads files or directories of your application
 * use KaririCode\ClassDiscovery\Exception\PathNotFoundException;
 *
 * throw PathNotFoundException::at('/app/missing');
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Exception\PathNotFoundException;
 * assert(PathNotFoundException::at('/app/missing')->getCode() === PathNotFoundException::CODE);
 * ```
 *
 * @api
 */
final class PathNotFoundException extends DiscoveryException implements Configuration, NotFound
{
    public const int CODE = 8701;

    /** The scan path that does not exist, as the application configured it. */
    public private(set) string $path = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-011).
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    public static function at(string $path): self
    {
        $missing = new self(message: 'A path to scan does not exist.', code: self::CODE);
        $missing->path = $path;

        return $missing;
    }
}
