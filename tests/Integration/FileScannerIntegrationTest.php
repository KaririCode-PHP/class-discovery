<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Integration;

use KaririCode\ClassDiscovery\Core\Cache\FileCacheStrategy;
use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
use KaririCode\ClassDiscovery\Core\Filter\StructuralFilter;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Scanner\ComposerNamespaceResolver;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
use KaririCode\ClassDiscovery\Exception\DiscoveryException;
use KaririCode\ClassDiscovery\Exception\ScanLimitExceededException;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use KaririCode\ClassDiscovery\Tests\TemporaryDirectories;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * FileScanner reads the namespace from each file's own declaration; the
 * ComposerNamespaceResolver is passed for API parity only (SRC-001).
 */
final class FileScannerIntegrationTest extends TestCase
{
    use FixturePaths;
    use TemporaryDirectories;

    private FileScanner $scanner;

    protected function setUp(): void
    {
        $this->scanner = new FileScanner();
    }

    #[Test]
    public function discoversEveryFixtureAndSkipsFilesWithoutTypes(): void
    {
        $result = $this->scanner->scan([self::fixturePath()]);

        self::assertCount(12, $result); // 13 fixture files; helper_functions.php declares no type
        self::assertFalse($result->hasErrors());
        self::assertGreaterThan(0.0, $result->getScanDuration());
        self::assertCount(0, $this->scanner->scan([self::fixturePath('helper_functions.php')]));
    }

    #[Test]
    public function detectsEachKindOfDeclaration(): void
    {
        self::assertTrue($this->fixture('SampleInterface')->isInterface);
        self::assertTrue($this->fixture('SampleEnum')->isEnum);
        self::assertTrue($this->fixture('SampleTrait')->isTrait);
        self::assertTrue($this->fixture('SampleAbstractClass')->isAbstract);

        $finalReadonly = $this->fixture('SampleFinalReadonlyClass');
        self::assertTrue($finalReadonly->isFinal);
        self::assertTrue($finalReadonly->isReadonly);
    }

    #[Test]
    public function implementsIsKeptWhenExtendsPrecedesIt(): void
    {
        $meta = $this->fixture('SampleClass');

        self::assertSame(self::fixtureClass('SampleAbstractClass'), $meta->parent);
        self::assertSame([self::fixtureClass('SampleInterface')], $meta->interfaces);
    }

    #[Test]
    public function memberModifiersDoNotLeakIntoClassMetadata(): void
    {
        // ChildClass promotes `private readonly float $extra`; the class itself is not readonly.
        $meta = $this->fixture('ChildClass');

        self::assertTrue($meta->isFinal);
        self::assertFalse($meta->isReadonly);
        self::assertSame(self::fixtureClass('SampleClass'), $meta->parent);
    }

    #[Test]
    public function memberAttributesDoNotLeakIntoClassAttributes(): void
    {
        $meta = $this->scanSource('Leak', <<<'PHP'
            namespace T;
            #[ClassLevel]
            final class Leak extends Base implements Contract
            {
                #[PropertyLevel] public int $count = 0;
                #[MethodLevel] public function run(): void {}
            }
            PHP);

        self::assertSame(['T\\ClassLevel'], array_keys($meta->attributes));
        self::assertSame(['T\\Contract'], $meta->interfaces);
    }

    #[Test]
    public function groupedAttributesAreAllCaptured(): void
    {
        $meta = $this->scanSource('Grouped', <<<'PHP'
            namespace T;
            #[First, Second(methods: ['GET', 'POST'], options: ['a' => [1, 2]]), \Fq\Third]
            final class Grouped {}
            PHP);

        self::assertSame(['T\\First', 'T\\Second', 'Fq\\Third'], array_keys($meta->attributes));
    }

    #[Test]
    public function repeatedAttributeIsFlagged(): void
    {
        $meta = $this->scanSource('Tagged', "namespace T;\n#[Tag('a')]\n#[Tag('b')]\n#[Once]\nclass Tagged {}");

        self::assertTrue($meta->attributes['T\\Tag']->isRepeated);
        self::assertCount(2, $meta->attributes['T\\Tag']->occurrences());
        self::assertFalse($meta->attributes['T\\Once']->isRepeated);
        self::assertCount(1, $meta->attributes['T\\Once']->occurrences());
    }

    #[Test]
    public function classConstantFetchBeforeTheDeclarationIsNotADeclaration(): void
    {
        $meta = $this->scanSource('Real', "namespace T;\nconst ALIAS = Other::class;\nfinal class Real {}");

        self::assertSame('T\\Real', $meta->name);
        self::assertTrue($meta->isFinal);
    }

    #[Test]
    public function anonymousClassesAreNotDeclarations(): void
    {
        $meta = $this->scanSource('Named', "namespace T;\n\$a = new class {};\n\$b = new readonly class {};\nclass Named {}");

        self::assertSame('T\\Named', $meta->name);
        self::assertFalse($meta->isReadonly);
    }

    #[Test]
    public function attributesOfEarlierCodeDoNotAttachToTheClass(): void
    {
        $meta = $this->scanSource('After', "namespace T;\n#[Pure]\nfunction helper(): int { return 1; }\nfinal class After {}");

        self::assertSame([], $meta->attributes);
        self::assertTrue($meta->isFinal);
    }

    #[Test]
    public function interfaceExtendsListsParentInterfaces(): void
    {
        $meta = $this->scanSource('Child', "namespace T;\ninterface Child extends First, \\Second {}");

        self::assertNull($meta->parent);
        self::assertSame(['T\\First', 'Second'], $meta->interfaces);
    }

    #[Test]
    public function enumBackingTypeIsNotMistakenForAnInterface(): void
    {
        $meta = $this->scanSource('Status', "namespace T;\nenum Status: string implements HasLabel { case On = 'on'; }");

        self::assertTrue($meta->isEnum);
        self::assertSame(['T\\HasLabel'], $meta->interfaces);
    }

    #[Test]
    public function filtersNarrowTheResult(): void
    {
        $result = $this->scanner->addFilter(new StructuralFilter(isFinal: true))->scan([self::fixturePath()]);

        self::assertGreaterThan(0, $result->count());
        foreach ($result as $meta) {
            self::assertTrue($meta->isFinal, "{$meta->name} should be final");
        }
    }

    #[Test]
    public function aNewLimitIsNotAnsweredFromTheCache(): void
    {
        $file = $this->temporaryDirectory() . '/Order.php';
        file_put_contents($file, '<?php final class Order {}');
        $cache = new MemoryCacheStrategy();

        $small = new FileScanner(maxFileSize: 10)->setCacheStrategy($cache)->scan([$file]);
        self::assertTrue($small->hasErrors());

        $raised = new FileScanner(maxFileSize: 1000)->setCacheStrategy($cache)->scan([$file]);
        self::assertFalse($raised->hasErrors());
        self::assertTrue($raised->hasClass('Order'));

        $this->expectException(ScanLimitExceededException::class);
        new FileScanner(maxFileSize: 1000, maxFiles: 0)->setCacheStrategy($cache)->scan([$file]);
    }

    #[Test]
    public function cacheHitReturnsTheSameInstance(): void
    {
        $this->scanner->setCacheStrategy(new MemoryCacheStrategy());

        self::assertSame($this->scanner->scan([self::fixturePath()]), $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function clearCacheForcesAFreshScan(): void
    {
        $this->scanner->setCacheStrategy(new MemoryCacheStrategy());
        $first = $this->scanner->scan([self::fixturePath()]);
        $this->scanner->clearCache();

        self::assertNotSame($first, $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function nestedDirectoriesAreScanned(): void
    {
        $meta = $this->scanner->scan([self::fixturePath('Nested')])->getClass(self::fixtureClass('Nested\\DeepClass'));

        self::assertNotNull($meta);
        self::assertSame('DeepClass', $meta->shortName);
    }

    #[Test]
    public function theResultIsInNameOrderWhateverThePathsSay(): void
    {
        $directory = $this->temporaryDirectory();
        $files = [];
        foreach (['Zebra', 'Apple', 'Mango'] as $name) {
            $files[] = "{$directory}/{$name}.php";
            file_put_contents("{$directory}/{$name}.php", "<?php\nfinal class {$name} {}\n");
        }
        $broken = ["{$directory}/Yak.php", "{$directory}/Bear.php"];
        array_map(static fn(string $file): int|false => file_put_contents($file, str_repeat(' ', 101)), $broken);

        $result = new FileScanner(maxFileSize: 100)->scan([...$files, ...$broken]);

        self::assertSame(['Apple', 'Mango', 'Zebra'], array_keys($result->getClasses()));
        self::assertSame([$broken[1], $broken[0]], array_keys($result->getErrors()));
    }

    /**
     * @param list<string> $order
     */
    #[Test]
    #[TestWith([['archive', 'billing']])]
    #[TestWith([['billing', 'archive']])]
    public function aClassThatTwoFilesDeclareIsReportedInAnyOrder(array $order): void
    {
        $directory = $this->temporaryDirectory();
        $paths = [];
        foreach ($order as $module) {
            mkdir("{$directory}/{$module}");
            file_put_contents("{$directory}/{$module}/Invoice.php", "<?php\nnamespace App;\nfinal class Invoice {}\n");
            $paths[] = "{$directory}/{$module}";
        }

        $result = $this->scanner->scan($paths);

        self::assertSame("{$directory}/archive/Invoice.php", $result->getClass('App\\Invoice')?->filePath);
        self::assertSame(
            ["{$directory}/billing/Invoice.php" => "Declares App\\Invoice, which {$directory}/archive/Invoice.php declares as well."],
            $result->getErrors(),
        );
    }

    #[Test]
    public function aFileThatTwoPathsReachIsReadAsOne(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents("{$directory}/Invoice.php", "<?php\nfinal class Invoice {}\n");

        $result = $this->scanner->scan([$directory, "{$directory}/Invoice.php"]);

        self::assertCount(1, $result);
        self::assertFalse($result->hasErrors());
    }

    #[Test]
    public function missingPathThrows(): void
    {
        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8701);

        $this->scanner->scan(['/nonexistent/path']);
    }

    #[Test]
    #[Group('fail-closed')]
    public function maxFilesIsEnforced(): void
    {
        $scanner = new FileScanner(maxFiles: 2);

        $this->expectException(DiscoveryException::class);
        $this->expectExceptionCode(8711);

        $scanner->scan([self::fixturePath()]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function filesAboveTheSizeLimitAreSkippedAndReported(): void
    {
        $file = $this->temporaryDirectory() . '/Large.php';
        file_put_contents($file, "<?php\nfinal class Large {}\n");

        $result = new FileScanner(maxFileSize: 10)->scan([$file]);

        self::assertCount(0, $result);
        self::assertSame([(string) realpath($file) => 'File size 27 exceeds the limit of 10 bytes.'], $result->getErrors());
    }

    #[Test]
    public function aFileThatCannotBeReadIsReportedAndTheOthersAreScanned(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/Closed.php', "<?php\nfinal class Closed {}\n");
        file_put_contents($directory . '/Open.php', "<?php\nfinal class Open {}\n");
        chmod($directory . '/Closed.php', 0);
        if (is_readable($directory . '/Closed.php')) {
            self::markTestSkipped('Running as root: file permissions cannot make a file unreadable (exercised in CI).');
        }

        $result = $this->scanner->scan([$directory]);

        self::assertSame(['Open'], array_keys($result->getClasses()));
        self::assertSame([(string) realpath($directory . '/Closed.php') => 'The file cannot be read.'], $result->getErrors());
    }

    #[Test]
    public function aCachedResultKeepsTheFilesItLeftOut(): void
    {
        $scanner = new FileScanner(maxFileSize: 10)->setCacheStrategy(new FileCacheStrategy($this->temporaryDirectory()));
        $errors = $scanner->scan([self::fixturePath('SampleEnum.php')])->getErrors();

        self::assertCount(1, $errors);
        self::assertSame($errors, $scanner->scan([self::fixturePath('SampleEnum.php')])->getErrors());
    }

    #[Test]
    public function maxFilesBoundaryIsInclusive(): void
    {
        // GLOB_BRACE is not portable (absent on musl), so count both levels explicitly.
        $files = count(glob(self::fixturePath() . '/*.php') ?: []) + count(glob(self::fixturePath() . '/*/*.php') ?: []);

        self::assertCount(12, new FileScanner(maxFiles: $files)->scan([self::fixturePath()]));

        $this->expectExceptionCode(8711);
        new FileScanner(maxFiles: $files - 1)->scan([self::fixturePath()]);
    }

    #[Test]
    public function maxFileSizeBoundaryIsInclusive(): void
    {
        $file = self::fixturePath('SampleEnum.php');
        $size = (int) filesize($file);

        $atTheLimit = new FileScanner(maxFileSize: $size)->scan([$file]);

        self::assertCount(1, $atTheLimit);
        self::assertFalse($atTheLimit->hasErrors());
        self::assertCount(0, new FileScanner(maxFileSize: $size - 1)->scan([$file]));
    }

    #[Test]
    public function scanDurationIsMeasuredInSeconds(): void
    {
        $duration = $this->scanner->scan([self::fixturePath()])->getScanDuration();

        self::assertGreaterThan(0.0, $duration);
        self::assertLessThan(60.0, $duration);
    }

    #[Test]
    public function clearCacheWithoutACacheIsANoOp(): void
    {
        $this->scanner->clearCache();

        self::assertCount(12, $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function commentsBetweenKeywordsAndNamesAreTolerated(): void
    {
        $meta = $this->scanSource('Tight', "namespace /* ns */T;\nfinal class /* doc */Tight extends /* base */ Base {}");

        self::assertSame('T\\Tight', $meta->name);
        self::assertSame('T\\Base', $meta->parent);
    }

    #[Test]
    public function bracedGlobalNamespaceYieldsAnUnqualifiedName(): void
    {
        $meta = $this->scanSource('Glob', "namespace {\n    final class Glob {}\n}");

        self::assertSame('Glob', $meta->name);
        self::assertSame('', $meta->namespace);
    }

    #[Test]
    public function adjacentAttributeGroupsAreBothCaptured(): void
    {
        $meta = $this->scanSource('Adjacent', "namespace T;\n#[First]#[Second]\nfinal class Adjacent {}");

        self::assertSame(['T\\First', 'T\\Second'], array_keys($meta->attributes));
    }

    #[Test]
    public function malformedHeadersNeitherCrashNorWarn(): void
    {
        $unterminated = $this->scanSource('Open', "namespace T;\n#[Broken(\nfinal class Open {}");
        self::assertSame(['T\\Broken'], array_keys($unterminated->attributes));

        $truncated = $this->scanSource('Truncated', "namespace T;\nfinal class Truncated extends Base");
        self::assertSame('T\\Base', $truncated->parent);
    }

    #[Test]
    public function onlyPhpFilesAreParsed(): void
    {
        $dir = $this->temporaryDirectory();
        file_put_contents($dir . '/Real.php', "<?php\nnamespace T;\nfinal class Real {}\n");
        file_put_contents($dir . '/notes.txt', "<?php\nnamespace T;\nfinal class Sneaky {}\n");
        file_put_contents($dir . '/legacy.inc', "<?php\nnamespace T;\nfinal class Legacy {}\n");

        self::assertSame(['T\\Real'], array_keys($this->scanner->scan([$dir])->getClasses()));
        self::assertCount(0, $this->scanner->scan([$dir . '/notes.txt']));
    }

    #[Test]
    public function importsAliasesGroupsAndRelativeNamesResolveLikePhp(): void
    {
        $meta = $this->scanSource('Ctl', <<<'PHP'
            namespace App\Http;
            use App\Attr\{Route, Guard as G};
            use \Psr\Log\LoggerAwareInterface;
            use function App\helper;
            use Attribute;
            $f = function () use ($x) {};
            #[Route('/x'), G, Attribute, namespace\Local, Unimported, \Fq\Abs, attr\Nested]
            final class Ctl extends Base\Controller implements LoggerAwareInterface, \Countable {}
            PHP);

        self::assertSame(
            ['App\\Attr\\Route', 'App\\Attr\\Guard', 'Attribute', 'App\\Http\\Local', 'App\\Http\\Unimported', 'Fq\\Abs', 'App\\Http\\attr\\Nested'],
            array_keys($meta->attributes),
            'unimported names stay in the current namespace: classes never fall back to global',
        );
        self::assertSame('App\\Http\\Base\\Controller', $meta->parent);
        self::assertSame(['Psr\\Log\\LoggerAwareInterface', 'Countable'], $meta->interfaces);
    }

    #[Test]
    public function aliasesAreCaseInsensitiveAndImportsResetPerNamespace(): void
    {
        $meta = $this->scanSource('Second', <<<'PHP'
            namespace First;
            use Vendor\Attr\Route;
            namespace Second;
            use Vendor\Attr\Route as Path;
            #[path, Route]
            final class Second {}
            PHP);

        self::assertSame(['Vendor\\Attr\\Route', 'Second\\Route'], array_keys($meta->attributes));
    }

    #[Test]
    public function mixedGroupsSkipFunctionAndConstImports(): void
    {
        $meta = $this->scanSource('Mixed', "namespace T;\nuse Lib\\{Model, function helper, const LIMIT};\n#[Model, helper]\nfinal class Mixed {}");

        self::assertSame(['Lib\\Model', 'T\\helper'], array_keys($meta->attributes));
    }

    #[Test]
    public function tokenModeNeverInstantiatesAttributes(): void
    {
        $attribute = $this->fixture('AttributedClass')->getAttribute(self::fixtureClass('SampleAttribute'));

        self::assertNotNull($attribute);
        self::assertNull($attribute->instance, 'token mode never loads, so it never instantiates');
    }

    private function fixture(string $shortName): ClassMetadata
    {
        $meta = $this->scanner->scan([self::fixturePath($shortName . '.php')])->getClass(self::fixtureClass($shortName));
        self::assertNotNull($meta, "Fixture {$shortName} was not discovered");

        return $meta;
    }

    private function scanSource(string $shortName, string $body): ClassMetadata
    {
        $file = $this->temporaryDirectory() . "/{$shortName}.php";
        file_put_contents($file, "<?php\n\ndeclare(strict_types=1);\n\n{$body}\n");

        $classes = array_values($this->scanner->scan([$file])->getClasses());
        self::assertCount(1, $classes, "Expected exactly one declaration in {$shortName}");

        return $classes[0];
    }
}
