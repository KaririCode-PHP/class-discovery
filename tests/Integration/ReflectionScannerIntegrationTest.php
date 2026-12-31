<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Integration;

use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
use KaririCode\ClassDiscovery\Core\Filter\StructuralFilter;
use KaririCode\ClassDiscovery\Core\Result\AttributeMetadata;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;
use KaririCode\ClassDiscovery\Enum\Visibility;
use KaririCode\ClassDiscovery\Tests\Fixture\MethodAttribute;
use KaririCode\ClassDiscovery\Tests\Fixture\PropertyAttribute;
use KaririCode\ClassDiscovery\Tests\Fixture\SampleAttribute;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use KaririCode\ClassDiscovery\Tests\Support\Specimen\Tag;
use KaririCode\ClassDiscovery\Tests\TemporaryDirectories;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Reflection mode loads the fixtures through Composer's autoloader
 * (autoload-dev maps KaririCode\ClassDiscovery\Tests\ to tests/).
 */
final class ReflectionScannerIntegrationTest extends TestCase
{
    use FixturePaths;
    use TemporaryDirectories;

    private ReflectionScanner $scanner;

    protected function setUp(): void
    {
        $this->scanner = new ReflectionScanner();
    }

    #[Test]
    public function reviewIgnoresExcludedUnloadedClasses(): void
    {
        $dir = $this->temporaryDirectory();
        file_put_contents($dir . '/Skip.php', '<?php namespace Outside; class Skip {}');
        $this->scanner->addFilter(new \KaririCode\ClassDiscovery\Core\Filter\NamespaceFilter('Inside'));
        self::assertSame([], $this->scanner->scan([$dir])->getErrors());
    }

    #[Test]
    public function reviewReportsUnreadableDirectories(): void
    {
        $dir = $this->temporaryDirectory();
        $blocked = $dir . '/blocked';
        mkdir($blocked, 0o000);
        try {
            if (is_readable($blocked)) {
                self::markTestSkipped('Requires an unprivileged account');
            }
            foreach ([new FileScanner(), new ReflectionScanner(), new \KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner(), new \KaririCode\ClassDiscovery\Core\Scanner\DirectoryScanner()] as $scanner) {
                self::assertArrayHasKey($blocked, $scanner->scan([$dir])->getErrors());
            }
        } finally {
            chmod($blocked, 0o700);
        }
    }

    #[Test]
    public function everyFixtureIsReflectedIncludingTraits(): void
    {
        $result = $this->scanner->scan([self::fixturePath()]);

        self::assertCount(12, $result);
        self::assertFalse($result->hasErrors());
        self::assertTrue($this->reflected($result->getClasses(), 'SampleTrait')->isTrait);
    }

    #[Test]
    public function hierarchyIsResolvedToFullyQualifiedNames(): void
    {
        $meta = $this->reflected($this->scanner->scan([self::fixturePath('SampleClass.php')])->getClasses(), 'SampleClass');

        self::assertSame(self::fixtureClass('SampleAbstractClass'), $meta->parent);
        self::assertSame([self::fixtureClass('SampleInterface')], $meta->interfaces);
        self::assertSame([self::fixtureClass('SampleTrait')], $meta->traits);
    }

    #[Test]
    public function membersAreReflectedWithTheirTypes(): void
    {
        $meta = $this->reflected($this->scanner->scan([self::fixturePath('SampleClass.php')])->getClasses(), 'SampleClass');

        self::assertSame(['name' => 'string', 'value' => 'int'], $meta->methods['__construct']->parameters);
        self::assertSame('string', $meta->methods['getName']->returnType);
        self::assertTrue($meta->properties['name']->isPromoted);
        self::assertTrue($meta->properties['name']->isReadonly);
        self::assertSame(Visibility::Private, $meta->properties['name']->visibility);
    }

    #[Test]
    public function attributesCarryResolvedNamesArgumentsAndTargets(): void
    {
        $meta = $this->reflected($this->scanner->scan([self::fixturePath('AttributedClass.php')])->getClasses(), 'AttributedClass');

        $classAttribute = $meta->getAttribute(self::fixtureClass('SampleAttribute'));
        self::assertNotNull($classAttribute);
        self::assertSame(['name' => 'test'], $classAttribute->arguments);
        self::assertTrue($meta->methods['execute']->hasAttribute(self::fixtureClass('MethodAttribute')));
        self::assertSame('field', $meta->properties['field']->getAttribute(self::fixtureClass('PropertyAttribute'))?->targetName);
    }

    #[Test]
    public function autoloadFailureIsReportedNotThrown(): void
    {
        // Loading a class whose parent does not exist raises \Error inside the autoloader.
        $dir = $this->temporaryDirectory();
        $file = $dir . '/Broken.php';
        file_put_contents($file, "<?php\nnamespace KcBroken;\nclass Broken extends \\KcNowhere\\MissingParent {}\n");
        $autoload = static function (string $class) use ($file): void {
            if ($class === 'KcBroken\\Broken') {
                require $file;
            }
        };
        spl_autoload_register($autoload);

        try {
            $result = $this->scanner->scan([$dir]);
        } finally {
            spl_autoload_unregister($autoload);
        }

        self::assertCount(0, $result);
        self::assertArrayHasKey('KcBroken\\Broken', $result->getErrors());
        self::assertStringContainsString('MissingParent', $result->getErrors()['KcBroken\\Broken']);
    }

    #[Test]
    public function classesTheAutoloaderCannotFindAreSkippedAndReported(): void
    {
        $dir = $this->temporaryDirectory();
        file_put_contents($dir . '/Ghost.php', "<?php\nnamespace KcGhost;\nclass Ghost {}\n");

        $result = $this->scanner->scan([$dir, self::fixturePath('SampleEnum.php')]);

        self::assertSame([self::fixtureClass('SampleEnum')], array_keys($result->getClasses()));
        self::assertSame(['KcGhost\\Ghost' => 'The autoloader does not find this type.'], $result->getErrors());
    }

    #[Test]
    public function filesTheInventoryLeavesOutAreReported(): void
    {
        $file = $this->temporaryDirectory() . '/Large.php';
        $handle = fopen($file, 'w');
        self::assertNotFalse($handle);
        ftruncate($handle, FileScanner::MAX_FILE_SIZE + 1);
        fclose($handle);

        $result = $this->scanner->scan([$file]);

        self::assertCount(0, $result);
        self::assertSame(
            [(string) realpath($file) => 'File size 10485761 exceeds the limit of 10485760 bytes.'],
            $result->getErrors(),
        );
    }

    #[Test]
    public function filtersApplyToReflectedMetadata(): void
    {
        $result = $this->scanner->addFilter(new StructuralFilter(isTrait: true))->scan([self::fixturePath()]);

        self::assertSame([self::fixtureClass('SampleTrait')], array_keys($result->getClasses()));
    }

    #[Test]
    public function cacheHitReturnsTheSameInstanceUntilCleared(): void
    {
        $this->scanner->setCacheStrategy(new MemoryCacheStrategy());
        $first = $this->scanner->scan([self::fixturePath()]);

        self::assertSame($first, $this->scanner->scan([self::fixturePath()]));

        $this->scanner->clearCache();
        self::assertNotSame($first, $this->scanner->scan([self::fixturePath()]));
    }

    #[Test]
    public function everyMemberShapeIsMapped(): void
    {
        $fqcn = 'KaririCode\\ClassDiscovery\\Tests\\Support\\Specimen\\MemberVariety';
        $meta = $this->scanner->scan([self::projectRoot() . '/tests/Support/Specimen/MemberVariety.php'])->getClass($fqcn);
        self::assertNotNull($meta);

        self::assertTrue($meta->isAbstract);
        self::assertSame(Visibility::Protected, $meta->methods['template']->visibility);
        self::assertTrue($meta->methods['template']->isAbstract);
        self::assertTrue($meta->methods['describe']->isStatic);
        self::assertSame(Visibility::Private, $meta->methods['combine']->visibility);
        self::assertNull($meta->methods['combine']->returnType, 'union return types have no single name');
        self::assertSame(['id' => 'string|int', 'raw' => 'mixed', 'items' => 'Countable'], $meta->methods['combine']->parameters);

        self::assertTrue($meta->properties['instances']->isStatic);
        self::assertSame('int', $meta->properties['instances']->type);
        self::assertTrue($meta->properties['instances']->hasDefault);
        self::assertSame(Visibility::Protected, $meta->properties['label']->visibility);
        self::assertSame('string', $meta->properties['label']->type);
        self::assertNull($meta->properties['key']->type);
        self::assertNull($meta->properties['untyped']->type);
        self::assertFalse($meta->properties['untyped']->isPromoted);
    }

    #[Test]
    public function attributesAreInstantiatedOnEveryTarget(): void
    {
        $meta = $this->reflected($this->scanner->scan([self::fixturePath('AttributedClass.php')])->getClasses(), 'AttributedClass');

        $class = $meta->getAttribute(self::fixtureClass('SampleAttribute'))?->instance;
        self::assertInstanceOf(SampleAttribute::class, $class);
        self::assertSame('test', $class->name, 'the instance carries its constructor arguments');
        self::assertInstanceOf(MethodAttribute::class, $meta->methods['execute']->getAttribute(self::fixtureClass('MethodAttribute'))?->instance);
        self::assertInstanceOf(PropertyAttribute::class, $meta->properties['field']->getAttribute(self::fixtureClass('PropertyAttribute'))?->instance);
    }

    #[Test]
    public function attributeThatCannotBeInstantiatedKeepsItsArguments(): void
    {
        $result = $this->scanner->scan([self::projectRoot() . '/tests/Support/Specimen/MisplacedAttribute.php']);
        $method = $result->getClass('KaririCode\\ClassDiscovery\\Tests\\Support\\Specimen\\MisplacedAttribute')?->methods['run'];
        self::assertNotNull($method);

        $attribute = $method->getAttribute(self::fixtureClass('SampleAttribute'));
        self::assertNotNull($attribute);
        self::assertNull($attribute->instance, 'a TARGET_CLASS attribute cannot be instantiated on a method');
        self::assertSame(['name' => 'misplaced'], $attribute->arguments);
        self::assertFalse($result->hasErrors(), 'a failed instantiation is not a scan error');
    }

    #[Test]
    public function everyApplicationOfARepeatedAttributeIsKept(): void
    {
        $specimen = 'KaririCode\\ClassDiscovery\\Tests\\Support\\Specimen\\';
        $meta = $this->scanner->scan([self::projectRoot() . '/tests/Support/Specimen/RepeatedAttribute.php'])->getClass($specimen . 'RepeatedAttribute');
        self::assertNotNull($meta);

        self::assertSame(['first', 'second', 'third'], self::tagsOf($meta->getAttribute($specimen . 'Tag')));
        self::assertSame(['get', 'head'], self::tagsOf($meta->methods['run']->getAttribute($specimen . 'Tag')));
        self::assertSame(['third'], $meta->getAttribute($specimen . 'Tag')?->arguments, 'the map keeps the last application');
    }

    /** @return list<string> */
    private static function tagsOf(?AttributeMetadata $attribute): array
    {
        $tags = [];

        foreach ($attribute?->occurrences() ?? [] as $occurrence) {
            self::assertTrue($occurrence->isRepeated);
            self::assertInstanceOf(Tag::class, $occurrence->instance);
            self::assertSame([$occurrence->instance->name], $occurrence->arguments);
            $tags[] = $occurrence->instance->name;
        }

        return $tags;
    }

    #[Test]
    public function scanDurationIsMeasured(): void
    {
        self::assertGreaterThan(0.0, $this->scanner->scan([self::fixturePath()])->getScanDuration());
    }

    /**
     * @param array<string, ClassMetadata> $classes
     */
    private function reflected(array $classes, string $shortName): ClassMetadata
    {
        $meta = $classes[self::fixtureClass($shortName)] ?? null;
        self::assertNotNull($meta, "{$shortName} was not reflected");

        return $meta;
    }
}
