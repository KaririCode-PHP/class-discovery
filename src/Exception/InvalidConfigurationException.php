<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Exception;

use KaririCode\Contract\Exception\Configuration;

/**
 * A configuration option has the wrong type. Raised instead of coercing,
 * so `'abc'` never silently becomes `0`.
 *
 * Preconditions: Choose the named constructor for the option type actually rejected.
 *
 * Thread-safety: No shared mutable configuration is changed by constructing the exception.
 *
 * Side effects: Reports the incorrect option type without coercing its value.
 *
 * References: ADR-011; SPEC-001 §9
 *
 * Example:
 *
 * ```php
 * // illustrative — shows the exception this call throws
 * use KaririCode\ClassDiscovery\Exception\InvalidConfigurationException;
 *
 * throw InvalidConfigurationException::option('max_files', 'int', 'string');
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Exception\InvalidConfigurationException;
 * assert(InvalidConfigurationException::notAnInteger('max_files')->getCode() === InvalidConfigurationException::CODE);
 * ```
 *
 * @api
 */
final class InvalidConfigurationException extends DiscoveryException implements Configuration
{
    public const int CODE = 8740;

    /** The option of the bridge whose value has the wrong type. */
    public private(set) string $option = '';

    /** @param string $option The id the container answered with another type. */
    public static function notADependencyAnalyzer(string $option): self
    {
        $failure = new self(message: "The container entry {$option} must be a DependencyAnalyzer.", code: self::CODE);
        $failure->option = $option;

        return $failure;
    }

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-011).
     */
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    public static function notAnArray(string $option): self
    {
        $failure = new self(message: "The option {$option} must be an array of named options.", code: self::CODE);
        $failure->option = $option;

        return $failure;
    }

    public static function notAnInteger(string $option): self
    {
        $failure = new self(message: "The option {$option} must be an integer.", code: self::CODE);
        $failure->option = $option;

        return $failure;
    }

    public static function notABoolean(string $option): self
    {
        $failure = new self(message: "The option {$option} must be a boolean.", code: self::CODE);
        $failure->option = $option;

        return $failure;
    }

    public static function notAString(string $option): self
    {
        $failure = new self(message: "The option {$option} must be a string.", code: self::CODE);
        $failure->option = $option;

        return $failure;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0; use the named constructor of the type the option needs, which keeps the rejected value out of the text.
     */
    public static function option(string $option, string $expected, string $actual): self
    {
        $failure = new self(message: "Invalid configuration option '{$option}': expected {$expected}, got {$actual}", code: self::CODE);
        $failure->option = $option;

        return $failure;
    }
}
