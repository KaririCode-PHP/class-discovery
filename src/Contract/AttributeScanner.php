<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Contract;

/**
 * Scanner specialized in PHP 8+ attribute discovery.
 *
 * The token-based implementation discovers annotations without loading
 * scanned classes. The contract supports PHP 8 attributes on class, method,
 * property, parameter and class-constant declarations.
 *
 * ## Ecosystem Integration
 *
 * | Consumer Component    | Discovered Attributes                      |
 * |-----------------------|--------------------------------------------|
 * | KaririCode\Router     | #[Route], #[Middleware], #[Guard]           |
 * | KaririCode\Console    | #[Command], #[Argument], #[Option]          |
 * | KaririCode\DI         | #[Singleton], #[Scoped], #[Tagged]          |
 * | KaririCode\Event      | #[EventListener], #[EventSubscriber]        |
 * | KaririCode\WebSocket  | #[WebSocketRoute], #[OnConnect], #[OnMessage] |
 * | KaririCode\I18n       | #[TranslatableResource]                     |
 *
 * Preconditions: Supply attribute FQCNs and permitted source paths; configure filters and cache before scanning.
 *
 * Thread-safety: Coordinate changes to mutable scanner configuration before overlapping scans.
 *
 * Side effects: The token-based implementation reads source files and may update its configured cache; it does not instantiate attributes.
 *
 * References: ADR-001; ADR-013; SPEC-001
 *
 * Example:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Contract\AttributeScanner;
 * use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner as TokenScanner;
 *
 * $directory = sys_get_temp_dir() . '/attribute-contract-' . bin2hex(random_bytes(8));
 * mkdir($directory, 0700);
 * $file = $directory . '/Annotated.php';
 * try {
 *     file_put_contents($file, '<?php namespace Example; #[\\Attribute] final class Annotated {}');
 *     $scanner = new TokenScanner();
 *     assert($scanner instanceof AttributeScanner);
 *     assert($scanner->discover(Attribute::class, [$file]) === ['Example\\Annotated']);
 * } finally {
 *     unlink($file);
 *     rmdir($directory);
 * }
 * ```
 *
 * @api
 */
interface AttributeScanner extends Scanner
{
    /**
     * Scan for a specific attribute class (single target).
     *
     * More efficient than scan() + manual filtering: exits early
     * when attribute match is impossible (no #[...] tokens in file).
     *
     * @param string $attributeClass Attribute FQCN (`Route::class`); token mode resolves
     *                               `use` imports, so both modes match the same name
     * @param array<string> $paths         Paths to scan
     *
     * @return DiscoveryResult Classes with the attribute
     */
    public function scanForAttribute(string $attributeClass, array $paths): DiscoveryResult;

    /**
     * Scan for multiple attributes (OR logic).
     *
     * Returns classes that have ANY of the specified attributes.
     * Useful for discovering all annotated components in a single pass.
     *
     * @param array<string> $attributeClasses Attribute identifiers (OR semantics)
     * @param array<string> $paths                  Paths to scan
     *
     * @return DiscoveryResult Classes with any matching attribute
     */
    public function scanForAttributes(array $attributeClasses, array $paths): DiscoveryResult;

    /**
     * FQCNs of the classes carrying the attribute — the class-finder shape
     * consumed through typed closures (`$scanner->discover(...)`).
     *
     * @param array<string> $paths Paths to scan
     *
     * @return list<string>
     */
    public function discover(string $attributeClass, array $paths): array;
}
