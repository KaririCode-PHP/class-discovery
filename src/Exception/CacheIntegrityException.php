<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Runtime;

/**
 * A cache entry decoded to something other than a discovery result —
 * corruption or tampering. The entry is purged before this is thrown.
 *
 * Preconditions: Use notAResult when a decoded entry is not a discovery result; the reader owns removal of the entry.
 *
 * Thread-safety: Construct per rejected cache entry; does not coordinate cache operations.
 *
 * Side effects: Construction reports an integrity error without mutating storage or interpreting payload contents.
 *
 * References: ADR-006; ADR-011
 *
 * Example:
 *
 * ```php
 * // illustrative — needs the setup of your application
 * use KaririCode\ClassDiscovery\Exception\CacheIntegrityException;
 *
 * throw CacheIntegrityException::tampered('scan-key', 'Invalid result type');
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Exception\CacheIntegrityException;
 * assert(CacheIntegrityException::notAResult('scan-key')->getCode() === CacheIntegrityException::CODE);
 * ```
 *
 * @api
 */
final class CacheIntegrityException extends DiscoveryException implements Runtime
{
    public const int CODE = 8720;

    /** The key of the cache entry that held no discovery result. */
    public private(set) string $key = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-011).
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    /** The entry held something other than a discovery result; it was purged. */
    public static function notAResult(string $key): self
    {
        $corrupted = new self(message: 'A cache entry held no discovery result and was purged.', code: self::CODE);
        $corrupted->key = $key;

        return $corrupted;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0; use notAResult(), whose text states the rule instead of taking it.
     */
    public static function tampered(string $key, string $reason): self
    {
        $corrupted = new self(message: "Cache entry '{$key}' is corrupted: {$reason}", code: self::CODE);
        $corrupted->key = $key;

        return $corrupted;
    }
}
