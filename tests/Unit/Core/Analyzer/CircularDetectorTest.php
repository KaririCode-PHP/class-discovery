<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Analyzer;

use KaririCode\ClassDiscovery\Core\Analyzer\CircularDetector;
use KaririCode\ClassDiscovery\Core\Analyzer\DependencyAnalyzer;
use KaririCode\ClassDiscovery\Core\Analyzer\DependencyCycle;
use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
use KaririCode\ClassDiscovery\Exception\DiscoveryException;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CircularDetectorTest extends TestCase
{
    use MetadataFactory;

    #[Test]
    public function reportsCyclesWithoutThrowingByDefault(): void
    {
        $detector = new CircularDetector(new DependencyAnalyzer());

        self::assertSame(
            ['App\\A → App\\B → App\\A'],
            array_map(static fn(DependencyCycle $cycle): string => $cycle->chain(), $detector->check(self::mutualDependency())),
        );
    }

    #[Test]
    public function throwsWithTheFormattedChainWhenConfigured(): void
    {
        $detector = new CircularDetector(new DependencyAnalyzer(), throwOnDetection: true);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8730);
        $this->expectExceptionMessage('App\\A → App\\B → App\\A');

        $detector->check(self::mutualDependency());
    }

    #[Test]
    public function acyclicResultNeitherThrowsNorReports(): void
    {
        $detector = new CircularDetector(new DependencyAnalyzer(), throwOnDetection: true);
        $result = new DiscoveryResult([
            'App\\A' => self::createClassMetadata(name: 'App\\A'),
            'App\\B' => self::createClassMetadata(name: 'App\\B', parent: 'App\\A'),
        ]);

        self::assertSame([], $detector->check($result));
    }

    private static function mutualDependency(): DiscoveryResult
    {
        return new DiscoveryResult([
            'App\\A' => self::createClassMetadata(
                name: 'App\\A',
                methods: ['__construct' => self::createMethodMetadata(name: '__construct', parameters: ['b' => 'App\\B'])],
            ),
            'App\\B' => self::createClassMetadata(
                name: 'App\\B',
                methods: ['__construct' => self::createMethodMetadata(name: '__construct', parameters: ['a' => 'App\\A'])],
            ),
        ]);
    }
}
