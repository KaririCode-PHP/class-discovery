<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Integration;

use KaririCode\ClassDiscovery\Contract\AttributeScanner as AttributeScannerContract;
use KaririCode\ClassDiscovery\Contract\CacheStrategy;
use KaririCode\ClassDiscovery\Core\Cache\ChainCacheStrategy;
use KaririCode\ClassDiscovery\Core\Cache\FileCacheStrategy;
use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
use KaririCode\ClassDiscovery\Exception\InsecureCacheDirectoryException;
use KaririCode\ClassDiscovery\Exception\InvalidConfigurationException;

/**
 * Bridge to KaririCode\Configurator for discovery configuration.
 *
 * Builds the scanner and cache strategy from the `discovery` configuration
 * section. Values are validated, not coerced: a wrong type fails fast with
 * InvalidConfigurationException (8740) instead of silently becoming 0/false.
 *
 * Optional dependency: kariricode/configurator
 *
 * ## Configuration Keys
 *
 * | Key             | Type                  | Default                                  |
 * |-----------------|-----------------------|------------------------------------------|
 * | max_file_size   | int                   | 10485760                                 |
 * | max_files       | int                   | 10000                                    |
 * | cache.enabled   | bool                  | true                                     |
 * | cache.dir       | string                | <sys temp>/kariricode_discovery_<uid>    |
 *
 * Integers accept numeric strings and booleans accept "true"/"false"/"1"/"0",
 * so values read from the environment work unchanged. Only absent options
 * take their defaults; an explicitly supplied null is rejected, including
 * an invalid cache directory when the cache is disabled.
 *
 * Preconditions: Options use documented types and names; invalid options are rejected instead of coerced.
 *
 * Thread-safety: Static factory methods hold no shared state; the returned scanner and cache have their own lifetimes.
 *
 * Side effects: Constructs scanner/cache; a file cache may create or inspect its directory.
 *
 * References: SPEC-001 §9; ADR-005; ADR-006
 *
 * Example:
 *
 * ```php
 * // illustrative — writes its cache under /var/cache/discovery
 * use KaririCode\ClassDiscovery\Integration\ConfiguratorBridge;
 *
 * $scanner = ConfiguratorBridge::createScanner([
 *     'max_files' => 5000,
 *     'cache' => ['dir' => '/var/cache/discovery'],
 * ]); // InvalidConfigurationException (8740) on a wrong type
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Integration\ConfiguratorBridge;
 * $scanner = ConfiguratorBridge::createScanner(['cache' => ['enabled' => false]]);
 * assert($scanner->scan([])->count() === 0);
 * ```
 *
 * @api
 */
final readonly class ConfiguratorBridge
{
    /**
     * @param array<string, mixed> $config Configuration array
     *
     * @throws InvalidConfigurationException On an option of the wrong type
     */
    public static function createScanner(array $config = []): AttributeScannerContract
    {
        $cacheConfig = self::section($config, 'cache');
        $cacheDirectory = self::optionalString($cacheConfig, 'dir');

        $scanner = new AttributeScanner(
            maxFileSize: self::int(config: $config, key: 'max_file_size', default: FileScanner::MAX_FILE_SIZE),
            maxFiles: self::int(config: $config, key: 'max_files', default: FileScanner::MAX_FILES_PER_SCAN),
        );

        if (self::bool(config: $cacheConfig, key: 'enabled', default: true)) {
            $scanner->setCacheStrategy(self::cacheAt($cacheDirectory));
        }

        return $scanner;
    }


    /**
     * Memory (L1) → File (L2). The default directory is per user, so two
     * accounts on one host never share — or fight over — a cache directory.
     *
     * @param array<string, mixed> $cacheConfig Cache configuration
     *
     * @throws InvalidConfigurationException On an option of the wrong type
     * @throws InsecureCacheDirectoryException When the cache directory is not private
     */
    public static function createCacheStrategy(array $cacheConfig = []): CacheStrategy
    {
        return self::cacheAt(self::optionalString($cacheConfig, 'dir'));
    }

    private static function cacheAt(?string $directory): CacheStrategy
    {
        return new ChainCacheStrategy(
            new MemoryCacheStrategy(),
            new FileCacheStrategy($directory ?? self::defaultCacheDirectory()),
        );
    }

    private static function defaultCacheDirectory(): string
    {
        $user = function_exists('posix_geteuid') ? (string) posix_geteuid() : hash('xxh32', get_current_user());

        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kariricode_discovery_' . $user;
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private static function section(array $config, string $key): array
    {
        return self::arrayValue($key, self::configured(config: $config, key: $key, default: []));
    }

    /**
     * @return array<string, mixed>
     */
    private static function arrayValue(string $key, mixed $value): array
    {
        if (!is_array($value) || !self::namesEveryOption($value)) {
            throw InvalidConfigurationException::notAnArray($key);
        }

        return $value;
    }

    /**
     * An option has a name: an entry under an integer key names none.
     *
     * @param array<array-key, mixed> $value
     *
     * @phpstan-assert-if-true array<string, mixed> $value
     * @psalm-assert-if-true array<string, mixed> $value
     */
    private static function namesEveryOption(array $value): bool
    {
        return array_all(array_keys($value), static fn(int|string $name): bool => is_string($name));
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function int(array $config, string $key, int $default): int
    {
        return self::intValue($key, self::configured(config: $config, key: $key, default: $default));
    }

    private static function intValue(string $key, mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);
        if ($int === false || is_bool($value)) {
            throw InvalidConfigurationException::notAnInteger($key);
        }

        return $int;
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function bool(array $config, string $key, bool $default): bool
    {
        return self::boolValue($key, self::configured(config: $config, key: $key, default: $default));
    }

    private static function boolValue(string $key, mixed $value): bool
    {
        $bool = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        if ($value === null || $bool === null) {
            throw InvalidConfigurationException::notABoolean($key);
        }

        return $bool;
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function optionalString(array $config, string $key): ?string
    {
        if (!array_key_exists($key, $config)) {
            return null;
        }

        $value = $config[$key];
        if (!is_string($value)) {
            throw InvalidConfigurationException::notAString($key);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function configured(array $config, string $key, mixed $default): mixed
    {
        return array_key_exists($key, $config) ? $config[$key] : $default;
    }
}
