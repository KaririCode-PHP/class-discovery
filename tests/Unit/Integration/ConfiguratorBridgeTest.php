<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Integration;

use KaririCode\ClassDiscovery\Core\Cache\ChainCacheStrategy;
use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner;
use KaririCode\ClassDiscovery\Exception\DiscoveryException;
use KaririCode\ClassDiscovery\Exception\InvalidConfigurationException;
use KaririCode\ClassDiscovery\Integration\ConfiguratorBridge;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use KaririCode\ClassDiscovery\Tests\TemporaryDirectories;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConfiguratorBridgeTest extends TestCase
{
    use FixturePaths;
    use TemporaryDirectories;

    #[Test]
    public function buildsAnAttributeScannerFromConfiguration(): void
    {
        $scanner = ConfiguratorBridge::createScanner([
            'cache' => ['enabled' => false],
        ]);

        self::assertInstanceOf(AttributeScanner::class, $scanner);
        self::assertCount(12, $scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function numericAndBooleanStringsFromTheEnvironmentAreAccepted(): void
    {
        $scanner = ConfiguratorBridge::createScanner([
            'max_files' => '1',
            'max_file_size' => '1048576',
            'cache' => ['enabled' => '0'],
        ]);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8711); // max_files '1' was honoured

        $scanner->scan([self::fixturePath()]);
    }

    #[Test]
    public function cacheStrategyIsMemoryOverFile(): void
    {
        $cache = ConfiguratorBridge::createCacheStrategy(['dir' => $this->temporaryDirectory() . '/cache']);

        self::assertInstanceOf(ChainCacheStrategy::class, $cache);
    }

    #[Test]
    public function absentCacheEnabledOptionTakesTheDefault(): void
    {
        $directory = $this->temporaryDirectory() . '/cache';
        ConfiguratorBridge::createScanner(['cache' => ['dir' => $directory]]);

        self::assertDirectoryExists($directory);
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('invalidConfigurations')]
    #[Test]
    #[Group('fail-closed')]
    public function invalidOptionsFailFast(array $config, string $option): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionCode(8740);
        $this->expectExceptionMessage("The option {$option} must be");

        ConfiguratorBridge::createScanner($config + ['cache' => ['enabled' => false]]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function cacheStrategyRejectsAnExplicitNullDirectory(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionCode(8740);
        $this->expectExceptionMessage('The option dir must be a string.');

        ConfiguratorBridge::createCacheStrategy(['dir' => null]);
    }

    /**
     * @return \Generator<string, array{array<string, mixed>, string}>
     */
    public static function invalidConfigurations(): \Generator
    {
        yield 'non-numeric max_files' => [['max_files' => 'many'], 'max_files'];
        yield 'boolean max_file_size' => [['max_file_size' => true], 'max_file_size'];
        yield 'float max_files' => [['max_files' => 1.5], 'max_files'];
        yield 'scalar cache section' => [['cache' => 'yes'], 'cache'];
        yield 'cache section without option names' => [['cache' => ['memory', 'file']], 'cache'];
        yield 'array cache.enabled' => [['cache' => ['enabled' => []]], 'enabled'];
        yield 'non-string cache.dir' => [['cache' => ['enabled' => true, 'dir' => 7]], 'dir'];
        yield 'present null max_files' => [['max_files' => null], 'max_files'];
        yield 'present null max_file_size' => [['max_file_size' => null], 'max_file_size'];
        yield 'present null cache section' => [['cache' => null], 'cache'];
        yield 'present null cache.enabled' => [['cache' => ['enabled' => null]], 'enabled'];
        yield 'present null cache.dir' => [['cache' => ['enabled' => true, 'dir' => null]], 'dir'];
        yield 'present null cache.dir when disabled' => [['cache' => ['enabled' => false, 'dir' => null]], 'dir'];
    }
}
