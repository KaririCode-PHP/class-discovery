<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Contract;

/**
 * Resolves fully qualified class names from filesystem paths using PSR-4 rules.
 *
 * Implementations typically parse composer.json autoload sections
 * to build the namespace-to-directory mapping.
 *
 * Preconditions: Provide paths and mappings using the chosen resolver convention; unknown mappings may return null.
 *
 * Thread-safety: Configure mutable mappings before sharing.
 *
 * Side effects: addMapping changes resolution state; resolver implementation may read metadata.
 *
 * References: SPEC-001; ADR-002
 *
 * Example:
 *
 * ```php
 * // illustrative — $resolver comes from your application or an earlier example
 * $resolver->resolve('/app/src/Http/HomeController.php'); // 'App\Http\HomeController'
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Contract\NamespaceResolver;
 * use KaririCode\ClassDiscovery\Core\Scanner\ComposerNamespaceResolver;
 * $directory = sys_get_temp_dir() . '/namespace-example-' . bin2hex(random_bytes(8));
 * mkdir($directory, 0700);
 * touch($directory . '/Order.php');
 * try {
 *     $resolver = new ComposerNamespaceResolver(composerJsonPath: $directory . '/composer.json');
 *     $resolver->addMapping('App', $directory);
 *     assert($resolver instanceof NamespaceResolver);
 *     assert($resolver->resolve($directory . '/Order.php') === 'App\\Order');
 * } finally {
 *     unlink($directory . '/Order.php');
 *     rmdir($directory);
 * }
 * ```
 *
 * @api
 */
interface NamespaceResolver
{
    /**
     * Resolve FQCN from a file path.
     *
     * @param string $filePath Absolute path to PHP file
     *
     * @return string|null FQCN or null if unresolvable
     */
    public function resolve(string $filePath): ?string;

    /**
     * Register a PSR-4 namespace prefix to directory mapping.
     *
     * @param string $prefix    Namespace prefix (e.g., 'App\\')
     * @param string $directory Base directory for the prefix
     *
     * @return self For method chaining
     */
    public function addMapping(string $prefix, string $directory): self;
}
