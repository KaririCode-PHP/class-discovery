<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Provider;

use KaririCode\ClassDiscovery\Contract\AttributeScanner;
use KaririCode\ClassDiscovery\Contract\Scanner;
use KaririCode\ClassDiscovery\Core\Analyzer\CircularDetector;
use KaririCode\ClassDiscovery\Core\Analyzer\DependencyAnalyzer;
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;
use KaririCode\ClassDiscovery\Exception\InvalidConfigurationException;
use KaririCode\ClassDiscovery\Integration\ConfiguratorBridge;
use KaririCode\Contract\DI\BindableContainer;
use KaririCode\Contract\DI\ServiceProvider;

/**
 * Registers class discovery in any container that implements the ecosystem
 * contract (Spec V4.3.3 §31) — the kernel, the DI component or a test double.
 *
 * `register()` only binds factories; nothing is built until first resolved,
 * so every provider can register before any boots. Options are the ones of
 * ConfiguratorBridge (SPEC-001 §9) and are validated when the scanner is
 * first built (8740 on a wrong type).
 *
 * | Id                   | Instance                                  |
 * |----------------------|-------------------------------------------|
 * | AttributeScanner     | token-mode scanner, cached per the options |
 * | Scanner              | the same AttributeScanner instance          |
 * | ReflectionScanner    | reflection mode — autoloads, trusted code only |
 * | DependencyAnalyzer   | stateless graph builder                    |
 * | CircularDetector     | non-throwing detector over that analyzer   |
 *
 * Preconditions: Register against BindableContainer with valid discovery options before resolving scanners.
 *
 * Thread-safety: Container lifetime and bound mutable scanners determine sharing; complete registrations before concurrent use.
 *
 * Side effects: Registers lazy bindings and factories; boot is a no-op. Resolving bindings may initialize the cache.
 *
 * References: SPEC-001 §9; ADR-005
 *
 * Example:
 *
 * ```php
 * // illustrative — $container comes from your application or an earlier example
 * use KaririCode\ClassDiscovery\Provider\ClassDiscoveryServiceProvider;
 *
 * $provider = new ClassDiscoveryServiceProvider(['max_files' => 5000]);
 * $provider->register($container);
 * $provider->boot();
 *
 * $container->get(AttributeScanner::class)->discover(Route::class, ['src/']);
 * ```
 *
 * Executable demonstration using the repository in-memory test adapter:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Provider\ClassDiscoveryServiceProvider;
 * use KaririCode\ClassDiscovery\Contract\AttributeScanner;
 * use KaririCode\ClassDiscovery\Tests\Support\InMemoryContainer;
 *
 * $container = new InMemoryContainer();
 * $provider = new ClassDiscoveryServiceProvider(['cache' => ['enabled' => false]]);
 * $provider->register($container);
 * assert($container->has(AttributeScanner::class) && $container->builds === 0);
 * assert($container->get(AttributeScanner::class) instanceof AttributeScanner);
 * ```
 *
 * @api
 */
final readonly class ClassDiscoveryServiceProvider implements ServiceProvider
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private array $config = [],
    ) {}

    public function register(BindableContainer $container): void
    {
        $config = $this->config;

        $container->bind(abstract: AttributeScanner::class, concrete: static fn(): AttributeScanner => ConfiguratorBridge::createScanner($config), singleton: true);
        $container->bind(abstract: Scanner::class, concrete: static fn(BindableContainer $c): mixed => $c->get(AttributeScanner::class), singleton: true);
        $container->bind(abstract: ReflectionScanner::class, concrete: static fn(): ReflectionScanner => new ReflectionScanner(), singleton: true);
        $container->bind(abstract: DependencyAnalyzer::class, concrete: null, singleton: true);
        $container->bind(abstract: CircularDetector::class, concrete: static fn(BindableContainer $c): CircularDetector => new CircularDetector(
            self::analyzer($c),
        ), singleton: true);
    }

    public function boot(): void {}

    /** @throws InvalidConfigurationException when the container answers with something else (8740) */
    private static function analyzer(BindableContainer $container): DependencyAnalyzer
    {
        /** @var mixed $analyzer Psalm reports a mixed assignment without it; a container answers with any type, narrowed below (E-077). */
        $analyzer = $container->get(DependencyAnalyzer::class);

        return $analyzer instanceof DependencyAnalyzer
            ? $analyzer
            : throw InvalidConfigurationException::notADependencyAnalyzer(DependencyAnalyzer::class);
    }
}
