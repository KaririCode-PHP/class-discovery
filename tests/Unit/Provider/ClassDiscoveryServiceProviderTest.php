<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Provider;

use KaririCode\ClassDiscovery\Contract\AttributeScanner;
use KaririCode\ClassDiscovery\Contract\Scanner;
use KaririCode\ClassDiscovery\Core\Analyzer\CircularDetector;
use KaririCode\ClassDiscovery\Core\Analyzer\DependencyAnalyzer;
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;
use KaririCode\ClassDiscovery\Exception\InvalidConfigurationException;
use KaririCode\ClassDiscovery\Provider\ClassDiscoveryServiceProvider;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use KaririCode\ClassDiscovery\Tests\Support\InMemoryContainer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ClassDiscoveryServiceProviderTest extends TestCase
{
    use FixturePaths;

    private InMemoryContainer $container;

    protected function setUp(): void
    {
        $this->container = new InMemoryContainer();
        $provider = new ClassDiscoveryServiceProvider([
            'cache' => ['enabled' => false],
        ]);
        $provider->register($this->container);
        $provider->boot();
    }

    #[Test]
    public function registerBindsWithoutBuilding(): void
    {
        $container = new InMemoryContainer();
        // A wrong option type proves laziness: register() succeeds, the first get() fails.
        new ClassDiscoveryServiceProvider(['max_files' => 'many'])->register($container);

        self::assertSame(0, $container->builds);
        self::assertTrue($container->has(AttributeScanner::class));

        $this->expectException(InvalidConfigurationException::class);
        $container->get(AttributeScanner::class);
    }

    #[Test]
    public function scannerIdsShareOneSingleton(): void
    {
        $scanner = $this->container->get(AttributeScanner::class);

        self::assertInstanceOf(AttributeScanner::class, $scanner);
        self::assertSame($scanner, $this->container->get(AttributeScanner::class));
        self::assertSame($scanner, $this->container->get(Scanner::class));
    }

    #[Test]
    public function resolvedScannerFindsClassesByFqcn(): void
    {
        $scanner = $this->container->get(AttributeScanner::class);
        self::assertInstanceOf(AttributeScanner::class, $scanner);

        self::assertSame(
            [self::fixtureClass('AttributedClass')],
            $scanner->discover(self::fixtureClass('SampleAttribute'), [self::fixturePath()]),
        );
    }

    #[Test]
    public function reflectionScannerUsesTheConfiguredResolver(): void
    {
        $scanner = $this->container->get(ReflectionScanner::class);
        self::assertInstanceOf(ReflectionScanner::class, $scanner);

        $meta = $scanner->scan([self::fixturePath('SampleClass.php')])->getClass(self::fixtureClass('SampleClass'));
        self::assertSame(self::fixtureClass('SampleAbstractClass'), $meta?->parent);
    }

    #[Test]
    public function detectorIsBuiltOverTheContainersAnalyzer(): void
    {
        $detector = $this->container->get(CircularDetector::class);

        self::assertInstanceOf(CircularDetector::class, $detector);
        self::assertInstanceOf(DependencyAnalyzer::class, $this->container->get(DependencyAnalyzer::class));
        self::assertSame($detector, $this->container->get(CircularDetector::class));
    }

    #[Test]
    public function anAnalyzerOfAnotherTypeIsRefused(): void
    {
        $this->container->bind(abstract: DependencyAnalyzer::class, concrete: static fn(): \stdClass => new \stdClass(), singleton: true);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionCode(8740);
        $this->expectExceptionMessage('The container entry ' . DependencyAnalyzer::class . ' must be a DependencyAnalyzer.');
        $this->container->get(CircularDetector::class);
    }
}
