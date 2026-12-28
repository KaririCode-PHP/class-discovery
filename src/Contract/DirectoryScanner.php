<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Contract;

/**
 * Scanner for recursive directory traversal with security constraints.
 *
 * Selects PHP files within caller-selected roots under a traversal depth,
 * file pattern and symlink policy before applying the discovery strategy.
 *
 * Preconditions: Supply permitted roots; choose depth, file pattern and symlink policy before scanning.
 *
 * Thread-safety: Traversal settings and filters are mutable; do not change them during an overlapping scan.
 *
 * Side effects: Enumerates paths and reads source files; may read or write a configured cache. Following links is opt-in and resolved targets remain inside the scan root.
 *
 * References: ADR-001; ADR-005; SPEC-001
 *
 * Example:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Contract\DirectoryScanner;
 * use KaririCode\ClassDiscovery\Core\Scanner\DirectoryScanner as TokenDirectoryScanner;
 *
 * $directory = sys_get_temp_dir() . '/directory-contract-' . bin2hex(random_bytes(8));
 * mkdir($directory, 0700);
 * $file = $directory . '/OrderController.php';
 * try {
 *     file_put_contents($file, '<?php namespace Example; final class OrderController {}');
 *     $scanner = new TokenDirectoryScanner();
 *     assert($scanner instanceof DirectoryScanner);
 *     $result = $scanner->setMaxDepth(3)->setPattern('*Controller.php')->setFollowSymlinks(false)->scan([$directory]);
 *     assert($result->hasClass('Example\\OrderController'));
 * } finally {
 *     unlink($file);
 *     rmdir($directory);
 * }
 * ```
 *
 * @api
 */
interface DirectoryScanner extends Scanner
{
    /**
     * Set maximum traversal depth (default: 10).
     *
     * @param int $depth Maximum directory nesting level
     *
     * @return self For method chaining
     */
    public function setMaxDepth(int $depth): self;

    /**
     * Set file pattern filter (glob syntax).
     *
     * @param string $pattern Glob pattern (e.g., '*Controller.php')
     *
     * @return self For method chaining
     */
    public function setPattern(string $pattern): self;

    /**
     * Enable or disable symlink following (default: false).
     *
     * When enabled, containment check validates symlink targets
     * resolve within the scanned root directory.
     *
     * @param bool $follow Whether to follow symlinks
     *
     * @return self For method chaining
     */
    public function setFollowSymlinks(bool $follow): self;
}
