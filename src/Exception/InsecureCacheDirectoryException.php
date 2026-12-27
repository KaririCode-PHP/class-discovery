<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Configuration;

/**
 * The file cache refuses a directory it cannot own privately (CWE-377):
 * a symlink, writable by group or other users, owned by another user, or impossible to create.
 * A deployment problem, so it surfaces at construction — fail closed.
 *
 * Preconditions: Use the constructor matching the directory or permission condition that actually failed.
 *
 * Thread-safety: Each instance reports one cache setup failure.
 *
 * Side effects: Construction creates a diagnostic only; directory checks and creation belong to FileCacheStrategy.
 *
 * References: ADR-006; ADR-011; CWE-377
 *
 * Example:
 *
 * ```php
 * // illustrative — needs the setup of your application
 * use KaririCode\ClassDiscovery\Exception\InsecureCacheDirectoryException;
 *
 * throw InsecureCacheDirectoryException::because('/tmp/cache', 'it is world-writable');
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Exception\InsecureCacheDirectoryException;
 * assert(InsecureCacheDirectoryException::worldWritable('/tmp/shared')->getCode() === InsecureCacheDirectoryException::REFUSED);
 * ```
 *
 * @api
 */
final class InsecureCacheDirectoryException extends DiscoveryException implements Configuration
{
    public const int REFUSED = 8721;
    public const int UNCREATABLE = 8722;

    /** The cache directory refused or not created. */
    public private(set) string $directory = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-011).
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    public static function symbolicLink(string $directory): self
    {
        $failure = new self(message: 'The cache directory is a symbolic link; it must be a real directory.', code: self::REFUSED);
        $failure->directory = $directory;

        return $failure;
    }

    public static function permissionsUnreadable(string $directory): self
    {
        $failure = new self(message: 'The permissions of the cache directory cannot be read.', code: self::REFUSED);
        $failure->directory = $directory;

        return $failure;
    }

    public static function worldWritable(string $directory): self
    {
        $failure = new self(message: 'The cache directory is writable by every user; it must not be.', code: self::REFUSED);
        $failure->directory = $directory;

        return $failure;
    }

    public static function groupWritable(string $directory): self
    {
        $failure = new self(message: 'The cache directory is writable by its group; it must not be.', code: self::REFUSED);
        $failure->directory = $directory;

        return $failure;
    }

    public static function ownedByAnotherUser(string $directory): self
    {
        $failure = new self(message: 'The cache directory belongs to another user than the one running the scan.', code: self::REFUSED);
        $failure->directory = $directory;

        return $failure;
    }

    public static function uncreatable(string $directory): self
    {
        $refused = new self(message: 'The cache directory does not exist and cannot be created.', code: self::UNCREATABLE);
        $refused->directory = $directory;

        return $refused;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0; use the named constructor of the rule the directory breaks.
     */
    public static function because(string $directory, string $reason): self
    {
        $failure = new self(message: "Refusing insecure cache directory {$directory}: {$reason}", code: self::REFUSED);
        $failure->directory = $directory;

        return $failure;
    }
}
