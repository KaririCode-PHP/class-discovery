<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\NotFound;

/**
 * A scan path that does not exist on disk.
 *
 * ```php
 * // illustrative — reads files or directories of your application
 * use KaririCode\ClassDiscovery\Exception\PathNotFoundException;
 *
 * throw PathNotFoundException::at('/app/missing');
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
