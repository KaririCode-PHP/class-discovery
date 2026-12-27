<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Runtime;

/**
 * A scan crossed one of its resource bounds — directory depth or file count.
 * The bounds cap the work a hostile or runaway tree can cause.
 *
 * Preconditions: Provide the observed depth/count and its configured bound to the respective named constructor.
 *
 * Thread-safety: Construct and inspect one failure per rejected scan.
 *
 * Side effects: Reports the violated resource limit without continuing traversal.
 *
 * References: ADR-011; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — needs the setup of your application
 * use KaririCode\ClassDiscovery\Exception\ScanLimitExceededException;
 *
 * throw ScanLimitExceededException::files(10_001, 10_000);
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Exception\ScanLimitExceededException;
 * assert(ScanLimitExceededException::files(10001, 10000)->getCode() === ScanLimitExceededException::FILES);
 * ```
 *
 * @api
 */
final class ScanLimitExceededException extends DiscoveryException implements Configuration, Runtime
{
    public const int DEPTH = 8710;
    public const int FILES = 8711;

    /** The depth or the file count the scan reached. */
    public private(set) int $reached = 0;

    /** The limit the scanner was configured with. */
    public private(set) int $limit = 0;

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-011).
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    public static function depth(int $depth, int $limit): self
    {
        $exceeded = new self(message: "Directory depth {$depth} exceeds the limit of {$limit}.", code: self::DEPTH);
        $exceeded->reached = $depth;
        $exceeded->limit = $limit;

        return $exceeded;
    }

    public static function files(int $count, int $limit): self
    {
        $exceeded = new self(message: "File count {$count} exceeds the limit of {$limit}.", code: self::FILES);
        $exceeded->reached = $count;
        $exceeded->limit = $limit;

        return $exceeded;
    }
}
