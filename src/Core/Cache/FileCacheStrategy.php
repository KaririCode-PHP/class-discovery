<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Cache;

use KaririCode\ClassDiscovery\Contract\CacheStrategy;
use KaririCode\ClassDiscovery\Contract\DiscoveryResult as DiscoveryResultContract;
use KaririCode\ClassDiscovery\Core\Result\AttributeMetadata;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
use KaririCode\ClassDiscovery\Core\Result\MethodMetadata;
use KaririCode\ClassDiscovery\Core\Result\PropertyMetadata;
use KaririCode\ClassDiscovery\Enum\AttributeTarget;
use KaririCode\ClassDiscovery\Exception\CacheIntegrityException;
use KaririCode\ClassDiscovery\Exception\InsecureCacheDirectoryException;
use Psr\Clock\ClockInterface;

/**
 * File-based cache using PHP serialization.
 *
 * Writes are atomic (unique temp file → rename).
 *
 * ## Security (fail closed)
 *
 * - The cache directory must be private: not a symlink, not writable by its group
 *   or by everyone and,
 *   where POSIX is available, owned by the current user — otherwise construction
 *   is refused. New directories are created 0700.
 * - Cache files are unserialized with an allow-list of this package's result
 *   classes, closing the PHP object-injection vector (CWE-502). Enums are
 *   restored natively; any other object inside attribute arguments cannot be
 *   restored faithfully, so such an entry is treated as a miss and recomputed.
 * - Keys are hashed into file names, so no key can address a path outside the
 *   cache directory (CWE-22). Temp files come from tempnam() (O_EXCL, 0600).
 *
 * Preconditions: Use an owner-controlled directory without write permission for its group; symlinks, insecure permissions and unsafe entry paths are rejected.
 *
 * Thread-safety: Directory access must be restricted to trusted processes; coordinate shared cache clearing with readers/writers.
 *
 * Side effects: Creates/reads/writes/deletes cache files; purges malformed/expired data without instantiating untrusted classes.
 *
 * References: ADR-006; SPEC-001; CWE-377
 *
 * Example:
 *
 * ```php
 * // illustrative — $scanner comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Core\Cache\FileCacheStrategy;
 *
 * $cache = new FileCacheStrategy('/var/cache/discovery'); // 8721 if the directory is not private
 * $scanner->setCacheStrategy($cache);
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Cache\FileCacheStrategy;
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
 * $directory = sys_get_temp_dir() . '/discovery-example-' . bin2hex(random_bytes(8));
 * $cache = new FileCacheStrategy($directory);
 * try {
 *     $cache->set('scan', new DiscoveryResult(), ttl: 60);
 *     assert($cache->get('scan')?->count() === 0);
 * } finally {
 *     $cache->clear();
 *     rmdir($directory);
 * }
 * ```
 *
 * @api
 */
final readonly class FileCacheStrategy implements CacheStrategy
{
    private const array ALLOWED_CLASSES = [
        DiscoveryResult::class,
        ClassMetadata::class,
        MethodMetadata::class,
        PropertyMetadata::class,
        AttributeMetadata::class,
        AttributeTarget::class,
    ];

    public function __construct(
        private string $cacheDirectory,
        private ClockInterface $clock = new SystemClock(),
    ) {
        if (!is_dir($this->cacheDirectory)
            && !@mkdir($this->cacheDirectory, 0o700, true)
            && !is_dir($this->cacheDirectory)
        ) {
            throw InsecureCacheDirectoryException::uncreatable($this->cacheDirectory);
        }

        $this->refuseAnInsecureDirectory();
    }

    public function get(string $key): ?DiscoveryResultContract
    {
        $path = $this->keyToPath($key);
        if (!is_file($path)) {
            return null;
        }

        $entry = $this->readEntry($path);
        if ($entry === null || ($entry['expires'] > 0 && $entry['expires'] < $this->clock->now()->getTimestamp())) {
            return $this->purge($path);
        }

        if (!$entry['result'] instanceof DiscoveryResultContract) {
            $this->purge($path);

            throw CacheIntegrityException::notAResult($key);
        }

        return self::isFaithful($entry['result']) ? $entry['result'] : $this->purge($path);
    }

    /**
     * Decodes a cache file; null when it is unreadable or not a well-formed entry.
     *
     * @return array{result: mixed, expires: int}|null
     */
    private function readEntry(string $path): ?array
    {
        $payload = file_get_contents($path);

        return $payload === false
            ? null
            : self::entryFrom(@unserialize($payload, ['allowed_classes' => self::ALLOWED_CLASSES]));
    }

    /**
     * @return array{result: mixed, expires: int}|null
     */
    private static function entryFrom(mixed $data): ?array
    {
        return is_array($data) ? self::entry($data['result'] ?? null, $data['expires'] ?? null) : null;
    }

    /**
     * @return array{result: mixed, expires: int}|null
     */
    private static function entry(mixed $result, mixed $expires): ?array
    {
        return $result !== null && is_int($expires) ? ['result' => $result, 'expires' => $expires] : null;
    }

    public function set(string $key, DiscoveryResultContract $result, int $ttl = 3600): void
    {
        // Best effort: a result that cannot be stored only costs a recomputation.
        try {
            $data = serialize([
                'result' => $result,
                'expires' => $ttl > 0 ? $this->clock->now()->getTimestamp() + $ttl : 0,
            ]);
        } catch (\Exception) {
            $this->delete($key); // e.g. an attribute instance that holds a closure

            return;
        }

        $path = $this->keyToPath($key);
        $tempPath = tempnam($this->cacheDirectory, 'kc_');
        if ($tempPath === false) {
            return;
        }

        if (file_put_contents($tempPath, $data, LOCK_EX) === false || !rename($tempPath, $path)) {
            @unlink($tempPath);
        }
    }

    public function delete(string $key): void
    {
        $path = $this->keyToPath($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function clear(): void
    {
        $files = glob($this->cacheDirectory . '/discovery_*.cache');
        if ($files === false) {
            return;
        }

        array_map('unlink', $files);
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    private function keyToPath(string $key): string
    {
        return $this->cacheDirectory . '/discovery_' . hash('xxh128', $key) . '.cache';
    }

    private function purge(string $path): null
    {
        @unlink($path);

        return null;
    }

    private function refuseAnInsecureDirectory(): void
    {
        $directory = $this->cacheDirectory;
        $permissions = fileperms($directory);

        match (true) {
            is_link($directory) => throw InsecureCacheDirectoryException::symbolicLink($directory),
            $permissions === false => throw InsecureCacheDirectoryException::permissionsUnreadable($directory),
            ($permissions & 0o002) !== 0 => throw InsecureCacheDirectoryException::worldWritable($directory),
            ($permissions & 0o020) !== 0 => throw InsecureCacheDirectoryException::groupWritable($directory),
            function_exists('posix_geteuid') && fileowner($directory) !== posix_geteuid()
                => throw InsecureCacheDirectoryException::ownedByAnotherUser($directory),
            default => null,
        };
    }

    /**
     * False when an attribute instance, or an object inside its arguments, is outside the allow-list
     * (restored as __PHP_Incomplete_Class): the cached copy would differ from a
     * fresh scan, so it must not be served.
     */
    private static function isFaithful(DiscoveryResultContract $result): bool
    {
        foreach ($result->getClasses() as $class) {
            foreach (self::attributesOf($class) as $attribute) {
                if ($attribute === null || $attribute->instance instanceof \__PHP_Incomplete_Class || self::containsIncompleteObject($attribute->arguments)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return iterable<AttributeMetadata|null> Null denotes a cyclic occurrence chain.
     */
    private static function attributesOf(ClassMetadata $class): iterable
    {
        foreach ([$class, ...array_values($class->methods), ...array_values($class->properties)] as $element) {
            foreach ($element->attributes as $attribute) {
                yield from self::attributeHistory($attribute);
            }
        }
    }

    /** @return iterable<AttributeMetadata|null> */
    private static function attributeHistory(AttributeMetadata $attribute): iterable
    {
        $seen = [];
        for ($item = $attribute; $item !== null; $item = $item->previous) {
            $identity = spl_object_id($item);
            if (isset($seen[$identity])) {
                yield null;

                return;
            }

            $seen[$identity] = true;
            yield $item;
        }
    }

    private static function containsIncompleteObject(mixed $value): bool
    {
        return $value instanceof \__PHP_Incomplete_Class
            || (is_array($value) && self::hasUnfaithfulArray($value));
    }

    /**
     * Explicit depth-first frames avoid the PHP stack limit. Reference IDs
     * distinguish an active cycle from an already inspected shared array.
     * @param array<array-key, mixed> $value
     */
    private static function hasUnfaithfulArray(array $value): bool
    {
        $frames = [[$value, null]];
        $active = [];
        $complete = [];
        while ($frames !== []) {
            [$items, $identity] = array_pop($frames);
            if ($items === null && $identity !== null) {
                unset($active[$identity]);
                $complete[$identity] = true;
                continue;
            }

            if ($identity !== null) {
                if (isset($active[$identity])) {
                    return true;
                }
                if (isset($complete[$identity])) {
                    continue;
                }

                $active[$identity] = true;
                $frames[] = [null, $identity];
            }

            if ($items !== null && self::queueArrayChildren($items, $frames)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<array-key, mixed>                           $items
     * @param list<array{array<array-key, mixed>|null, ?string}> $frames
     */
    private static function queueArrayChildren(array $items, array &$frames): bool
    {
        foreach (array_keys($items) as $key) {
            if ($items[$key] instanceof \__PHP_Incomplete_Class) {
                return true;
            }
            if (is_array($items[$key])) {
                $identity = \ReflectionReference::fromArrayElement($items, $key)?->getId();
                $frames[] = [$items[$key], $identity];
            }
        }

        return false;
    }
}
