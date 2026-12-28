<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Integration;

use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
use KaririCode\ClassDiscovery\Core\Filter\StructuralFilter;
use KaririCode\ClassDiscovery\Core\Scanner\DirectoryScanner;
use KaririCode\ClassDiscovery\Exception\DiscoveryException;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use KaririCode\ClassDiscovery\Tests\TemporaryDirectories;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DirectoryScannerIntegrationTest extends TestCase
{
    use FixturePaths;
    use TemporaryDirectories;

    private DirectoryScanner $scanner;

    protected function setUp(): void
    {
        $this->scanner = new DirectoryScanner();
    }

    #[Test]
    public function defaultsDiscoverEveryFixture(): void
    {
        self::assertCount(12, $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function nestedLevelIsWithinDepthOne(): void
    {
        $result = $this->scanner->setMaxDepth(1)->scan([self::fixturePath()]);

        self::assertTrue($result->hasClass(self::fixtureClass('Nested\\DeepClass')));
    }

    #[Test]
    #[Group('fail-closed')]
    public function maxDepthExceededThrows(): void
    {
        $root = $this->temporaryDirectory();
        mkdir($root . '/a/b/c', 0o700, true);
        file_put_contents($root . '/a/b/c/Deep.php', "<?php\nnamespace T;\nclass Deep {}\n");

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8710);

        $this->scanner->setMaxDepth(1)->scan([$root]);
    }

    #[Test]
    public function patternSelectsFilesByBasename(): void
    {
        $result = $this->scanner->setPattern('*Interface.php')->scan([self::fixturePath()]);

        self::assertSame([self::fixtureClass('SampleInterface')], array_keys($result->getClasses()));
    }

    #[Test]
    #[Group('fail-closed')]
    public function symlinksAreSkippedByDefault(): void
    {
        $root = $this->temporaryDirectory();
        file_put_contents($root . '/Real.php', "<?php\nnamespace T;\nclass Real {}\n");
        $outside = $this->temporaryDirectory();
        file_put_contents($outside . '/Outside.php', "<?php\nnamespace T;\nclass Outside {}\n");
        symlink($outside, $root . '/linked');

        self::assertSame(['T\\Real'], array_keys($this->scanner->scan([$root])->getClasses()));
    }

    #[Test]
    public function followedSymlinkInsideTheRootIsTraversed(): void
    {
        $root = $this->temporaryDirectory();
        mkdir($root . '/real');
        file_put_contents($root . '/real/Inner.php', "<?php\nnamespace T;\nclass Inner {}\n");
        symlink($root . '/real', $root . '/alias');

        self::assertTrue($this->scanner->setFollowSymlinks(true)->scan([$root])->hasClass('T\\Inner'));
    }

    #[Test]
    #[Group('fail-closed')]
    public function followedSymlinkToASiblingSharingThePrefixIsRejected(): void
    {
        // Regression (CWE-22): '/x/src-evil' used to pass a plain prefix check against root '/x/src'.
        $base = $this->temporaryDirectory();
        mkdir($base . '/src');
        mkdir($base . '/src-evil');
        file_put_contents($base . '/src-evil/Evil.php', "<?php\nnamespace T;\nclass Evil {}\n");
        symlink($base . '/src-evil', $base . '/src/escape');

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8702);

        $this->scanner->setFollowSymlinks(true)->scan([$base . '/src']);
    }

    #[Test]
    public function repeatedScansReuseTheCache(): void
    {
        // Regression (SRC-003): filters were re-added on every scan, drifting the cache key.
        $this->scanner->addFilter(new StructuralFilter(isFinal: true))->setCacheStrategy(new MemoryCacheStrategy());

        self::assertSame($this->scanner->scan([self::fixturePath()]), $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function missingPathThrows(): void
    {
        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8701);

        $this->scanner->scan(['/absolutely/nonexistent/path']);
    }

    #[Test]
    public function singleFileMatchingThePattern(): void
    {
        self::assertTrue($this->scanner->scan([self::fixturePath('SampleEnum.php')])->hasClass(self::fixtureClass('SampleEnum')));
    }

    #[Test]
    public function directoryWithoutMatchesYieldsAnEmptyResult(): void
    {
        self::assertCount(0, $this->scanner->setPattern('*.inc')->scan([self::fixturePath()]));
    }

    #[Test]
    public function maxDepthIsClampedToOne(): void
    {
        $result = $this->scanner->setMaxDepth(0)->scan([self::fixturePath()]);

        self::assertTrue($result->hasClass(self::fixtureClass('Nested\\DeepClass')));
    }

    #[Test]
    public function followedLinkToTheRootItselfIsInsideAndBoundedByDepth(): void
    {
        $root = $this->temporaryDirectory();
        file_put_contents($root . '/Real.php', "<?php\nnamespace T;\nclass Real {}\n");
        symlink($root, $root . '/self');

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8710); // a cycle, not an escape (1003)

        $this->scanner->setFollowSymlinks(true)->setMaxDepth(3)->scan([$root]);
    }

    #[Test]
    public function clearCacheWithoutACacheIsANoOp(): void
    {
        $this->scanner->clearCache();

        self::assertCount(12, $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function clearCacheEmptiesTheConfiguredCache(): void
    {
        $this->scanner->setCacheStrategy(new MemoryCacheStrategy());
        $first = $this->scanner->scan([self::fixturePath()]);
        self::assertSame($first, $this->scanner->scan([self::fixturePath()]), 'served from the cache');

        $this->scanner->clearCache();

        self::assertNotSame($first, $this->scanner->scan([self::fixturePath()]));
    }
}
