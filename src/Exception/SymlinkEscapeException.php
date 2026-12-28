<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Runtime;

/**
 * A followed symbolic link resolves outside the scan root (CWE-22).
 * Raised instead of silently skipping, so a hostile link fails closed.
 *
 * Preconditions: Provide the rejected link, its resolved target and scan root to outside.
 *
 * Thread-safety: Construct and inspect a separate failure per operation.
 *
 * Side effects: Construction records a fixed failure diagnostic; it does not resolve or follow the link.
 *
 * References: ADR-011; SPEC-001; CWE-22
 *
 * Example:
 *
 * ```php
 * // illustrative — needs the setup of your application
 * use KaririCode\ClassDiscovery\Exception\SymlinkEscapeException;
 *
 * throw SymlinkEscapeException::outside('/app/src/link', '/etc', '/app/src');
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Exception\SymlinkEscapeException;
 * $failure = SymlinkEscapeException::outside('/app/src/link', '/elsewhere', '/app/src');
 * assert($failure->getCode() === SymlinkEscapeException::CODE);
 * ```
 *
 * @api
 */
final class SymlinkEscapeException extends DiscoveryException implements Configuration, Runtime
{
    public const int CODE = 8702;

    /** The symbolic link found under the scan root. */
    public private(set) string $link = '';

    /** Where the link points, or 'unresolvable' when it cannot be resolved. */
    public private(set) string $target = '';

    /** The scan root the link escapes. */
    public private(set) string $root = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-011).
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    public static function outside(string $link, string $target, string $root): self
    {
        $escape = new self(message: 'A symbolic link under a scan root points outside it.', code: self::CODE);
        $escape->link = $link;
        $escape->target = $target;
        $escape->root = $root;

        return $escape;
    }
}
