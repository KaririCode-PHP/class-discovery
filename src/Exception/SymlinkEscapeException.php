<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Runtime;

/**
 * A followed symbolic link resolves outside the scan root (CWE-22).
 * Raised instead of silently skipping, so a hostile link fails closed.
 *
 * ```php
 * // illustrative — needs the setup of your application
 * use KaririCode\ClassDiscovery\Exception\SymlinkEscapeException;
 *
 * throw SymlinkEscapeException::outside('/app/src/link', '/etc', '/app/src');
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
