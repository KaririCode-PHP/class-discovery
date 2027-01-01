<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Exception;

use KaririCode\ClassDiscovery\Core\Analyzer\DependencyCycle;
use KaririCode\ClassDiscovery\Exception\CacheIntegrityException;
use KaririCode\ClassDiscovery\Exception\CircularDependencyException;
use KaririCode\ClassDiscovery\Exception\DiscoveryException;
use KaririCode\ClassDiscovery\Exception\InsecureCacheDirectoryException;
use KaririCode\ClassDiscovery\Exception\InvalidConfigurationException;
use KaririCode\ClassDiscovery\Exception\PathNotFoundException;
use KaririCode\ClassDiscovery\Exception\ScanLimitExceededException;
use KaririCode\ClassDiscovery\Exception\SymlinkEscapeException;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\ExceptionInterface;
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\Runtime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExceptionFamiliesTest extends TestCase
{
    /**
     * @param list<class-string> $families
     */
    #[Test]
    #[DataProvider('factories')]
    public function eachFailureCarriesItsCodeItsFixedTextAndItsFamilies(DiscoveryException $exception, int $code, array $families, string $message): void
    {
        self::assertSame($code, $exception->getCode());
        self::assertSame($message, $exception->getMessage());

        foreach ($families as $family) {
            self::assertInstanceOf($family, $exception);
        }
    }

    /**
     * @return \Generator<string, array{DiscoveryException, int, list<class-string>, string}>
     */
    public static function factories(): \Generator
    {
        yield 'path not found' => [PathNotFoundException::at('/missing'), 8701, [Configuration::class, NotFound::class], 'A path to scan does not exist.'];
        yield 'symlink escape' => [SymlinkEscapeException::outside('/r/link', '/etc', '/r'), 8702, [Configuration::class, Runtime::class], 'A symbolic link under a scan root points outside it.'];
        yield 'depth limit' => [ScanLimitExceededException::depth(15, 10), 8710, [Configuration::class, Runtime::class], 'Directory depth 15 exceeds the limit of 10.'];
        yield 'file limit' => [ScanLimitExceededException::files(20_000, 10_000), 8711, [Configuration::class, Runtime::class], 'File count 20000 exceeds the limit of 10000.'];
        yield 'cache entry without a result' => [CacheIntegrityException::notAResult('k'), 8720, [Runtime::class], 'A cache entry held no discovery result and was purged.'];
        yield 'cache directory is a link' => [InsecureCacheDirectoryException::symbolicLink('/tmp/c'), 8721, [Configuration::class], 'The cache directory is a symbolic link; it must be a real directory.'];
        yield 'cache directory permissions unreadable' => [InsecureCacheDirectoryException::permissionsUnreadable('/tmp/c'), 8721, [Configuration::class], 'The permissions of the cache directory cannot be read.'];
        yield 'cache directory world-writable' => [InsecureCacheDirectoryException::worldWritable('/tmp/c'), 8721, [Configuration::class], 'The cache directory is writable by every user; it must not be.'];
        yield 'cache directory group-writable' => [InsecureCacheDirectoryException::groupWritable('/tmp/c'), 8721, [Configuration::class], 'The cache directory is writable by its group; remove that permission.'];
        yield 'cache directory of another user' => [InsecureCacheDirectoryException::ownedByAnotherUser('/tmp/c'), 8721, [Configuration::class], 'The cache directory belongs to another user than the one running the scan.'];
        yield 'uncreatable cache directory' => [InsecureCacheDirectoryException::uncreatable('/proc/c'), 8722, [Configuration::class], 'The cache directory does not exist and cannot be created.'];
        yield 'circular dependency' => [CircularDependencyException::among(new DependencyCycle(['A', 'B', 'A'])), 8730, [Configuration::class, Runtime::class], 'Circular dependency detected: A → B → A'];
        yield 'option not an array' => [InvalidConfigurationException::notAnArray('paths'), 8740, [Configuration::class], 'The option paths must be an array of named options.'];
        yield 'option not an integer' => [InvalidConfigurationException::notAnInteger('max_files'), 8740, [Configuration::class], 'The option max_files must be an integer.'];
        yield 'option not a boolean' => [InvalidConfigurationException::notABoolean('follow_symlinks'), 8740, [Configuration::class], 'The option follow_symlinks must be a boolean.'];
        yield 'option not a string' => [InvalidConfigurationException::notAString('cache_dir'), 8740, [Configuration::class], 'The option cache_dir must be a string.'];
        yield 'analyzer of another type' => [InvalidConfigurationException::notADependencyAnalyzer('App\\Analyzer'), 8740, [Configuration::class], 'The container entry App\\Analyzer must be a DependencyAnalyzer.'];
    }

    #[Test]
    public function aRejectedPathOrDirectoryStaysOutOfTheTextAndInTheData(): void
    {
        $missing = PathNotFoundException::at('/secret/missing');
        $refused = InsecureCacheDirectoryException::worldWritable('/secret/cache');
        $uncreatable = InsecureCacheDirectoryException::uncreatable('/secret/other');

        self::assertStringNotContainsString('/secret', $missing->getMessage() . $refused->getMessage() . $uncreatable->getMessage());
        self::assertSame('/secret/missing', $missing->path);
        self::assertSame('/secret/cache', $refused->directory);
        self::assertSame('/secret/other', $uncreatable->directory);
    }

    #[Test]
    public function aSymlinkEscapeKeepsTheLinkTheTargetAndTheRoot(): void
    {
        $escape = SymlinkEscapeException::outside('/r/link', '/etc', '/r');

        self::assertSame(['/r/link', '/etc', '/r'], [$escape->link, $escape->target, $escape->root]);
    }

    #[Test]
    public function aLimitKeepsWhatTheScanReachedAndTheLimit(): void
    {
        $depth = ScanLimitExceededException::depth(15, 10);
        $files = ScanLimitExceededException::files(20_000, 10_000);

        self::assertSame([15, 10], [$depth->reached, $depth->limit]);
        self::assertSame([20_000, 10_000], [$files->reached, $files->limit]);
    }

    #[Test]
    public function theOtherFailuresKeepTheirKeyTheirOptionAndTheirCycles(): void
    {
        $cycle = new DependencyCycle(['A', 'B', 'A']);

        self::assertSame('k', CacheIntegrityException::notAResult('k')->key);
        self::assertSame('max_files', InvalidConfigurationException::notAnInteger('max_files')->option);
        self::assertSame([$cycle], CircularDependencyException::among($cycle)->cycles);
    }

    #[Test]
    public function eachRefusalOfTheCacheDirectoryKeepsTheDirectoryAndItsCode(): void
    {
        $refusals = [
            InsecureCacheDirectoryException::symbolicLink('/tmp/a'),
            InsecureCacheDirectoryException::permissionsUnreadable('/tmp/b'),
            InsecureCacheDirectoryException::worldWritable('/tmp/c'),
            InsecureCacheDirectoryException::ownedByAnotherUser('/tmp/d'),
            InsecureCacheDirectoryException::groupWritable('/tmp/e'),
        ];

        self::assertSame(
            [['/tmp/a', 8721], ['/tmp/b', 8721], ['/tmp/c', 8721], ['/tmp/d', 8721], ['/tmp/e', 8721]],
            array_map(static fn(InsecureCacheDirectoryException $refusal): array => [$refusal->directory, $refusal->getCode()], $refusals),
        );
    }

    #[Test]
    public function theCyclesStayAListWhenACallerNamesTheOtherCycles(): void
    {
        $first = new DependencyCycle(['A', 'B', 'A']);
        $second = new DependencyCycle(['C', 'D', 'C']);

        self::assertSame([$first, $second], CircularDependencyException::among($first, other: $second)->cycles);
    }

    #[Test]
    public function aDeprecatedConstructorKeepsTheDefaultsOfAnException(): void
    {
        $failures = [
            new PathNotFoundException(),
            new SymlinkEscapeException(),
            new ScanLimitExceededException(),
            new CacheIntegrityException(),
            new InsecureCacheDirectoryException(),
            new CircularDependencyException(),
            new InvalidConfigurationException(),
        ];

        self::assertSame(
            array_fill(0, 7, ['', 0, null]),
            array_map(static fn(DiscoveryException $failure): array => [$failure->getMessage(), $failure->getCode(), $failure->getPrevious()], $failures),
        );
    }

    #[Test]
    public function theDeprecatedConstructorsStillBuildTheirFailures(): void
    {
        self::assertSame("Cache entry 'k' is corrupted: Invalid result type", CacheIntegrityException::tampered('k', 'Invalid result type')->getMessage());
        self::assertSame('/tmp/c', InsecureCacheDirectoryException::because('/tmp/c', 'it is world-writable')->directory);
        self::assertSame(8721, InsecureCacheDirectoryException::because('/tmp/c', 'it is world-writable')->getCode());
        self::assertSame('max_files', InvalidConfigurationException::option('max_files', 'int', 'string')->option);
        self::assertSame('Circular dependency detected: A → B → A', CircularDependencyException::chain('A → B → A')->getMessage());
    }

    #[Test]
    public function everyFailureIsCatchableThroughTheContractRoot(): void
    {
        $this->expectException(ExceptionInterface::class);
        $this->expectExceptionCode(8701);

        throw PathNotFoundException::at('/x');
    }
}
