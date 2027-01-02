<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Scanner;

use KaririCode\ClassDiscovery\Contract\ClassFilter;

/**
 * Deterministic cache key for one scan request.
 *
 * Two requests share a key only when they name the same scanner, the same paths
 * (after realpath) and filters with the same *configuration*: each filter's
 * serialized state participates, not just its class name, so
 * `AttributeFilter('A')` and `AttributeFilter('B')` can never collide in a
 * shared cache.
 *
 * @internal Shared by the scanners of this package; not part of the public API.
 */
final readonly class ScanCacheKey
{
    /**
     * Raised when the result changes shape: an entry that an earlier release
     * wrote is then a miss. 2: attributes keep every application (3.3.0).
     * 3: the errors name what the scan left out, and the limits are part of the key (3.4.0).
     * 4: the errors name a class that two files declare, and the classes are in name order (4.0.0).
     */
    private const string FORMAT = '4';

    private function __construct(
        public string $value,
    ) {}

    /**
     * @param array<string>      $paths
     * @param list<ClassFilter>  $filters
     */
    public static function of(string $scanner, array $paths, array $filters): self
    {
        $parts = [self::FORMAT, $scanner];

        foreach ($paths as $path) {
            $realPath = realpath($path);
            $parts[] = $realPath === false ? $path : $realPath;
        }

        foreach ($filters as $filter) {
            $parts[] = self::fingerprint($filter);
        }

        return new self(hash('xxh128', implode("\0", $parts)));
    }

    /**
     * Configuration-sensitive identity of a filter. A filter that cannot be
     * serialized (e.g. one holding a closure) falls back to object identity:
     * it may miss across processes but can never produce a false hit.
     */
    private static function fingerprint(ClassFilter $filter): string
    {
        try {
            return serialize($filter);
        } catch (\Exception) {
            return $filter::class . '#' . spl_object_id($filter);
        }
    }
}
