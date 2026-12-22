<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Integration;

use KaririCode\ClassDiscovery\Core\Cache\MemoryCacheStrategy;
use KaririCode\ClassDiscovery\Core\Filter\AttributeFilter;
use KaririCode\ClassDiscovery\Core\Filter\InterfaceFilter;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
use KaririCode\ClassDiscovery\Tests\Fixture\SampleAttribute;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use KaririCode\ClassDiscovery\Tests\Support\RecordingFilter;
use KaririCode\ClassDiscovery\Tests\TemporaryDirectories;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What FileScanner leaves unread, it leaves unread without a difference: the
 * header alone says what the whole file says of a type, and a file refused by
 * its text declares nothing that the filter would keep (ADR-013).
 */
final class HeaderScanTest extends TestCase
{
    use FixturePaths;
    use TemporaryDirectories;

    /** @return iterable<string, array{string, bool}> The code, and whether it declares the type Target */
    public static function sources(): iterable
    {
        yield 'a class' => ['final class Target extends Base implements One, Two { public int $a = 1; }', true];
        yield 'an interface' => ['interface Target extends One, Two { }', true];
        yield 'an enum with a backing type' => ["enum Target: string implements One { case A = 'a'; }", true];
        yield 'comments that mention another type' => ["/* class Other { */ // class Other {\n# class Other {\nclass Target extends Base { }", true];
        yield 'an example in the docblock' => ["/**\n * final class Other extends One {\n * }\n */\nabstract class Target extends Base { }", true];
        yield 'strings that mention another type' => ["\$a = 'class Other {'; \$b = \"class Other {\";\nclass Target extends Base { }", true];
        yield 'an attribute that mentions another type' => ["#[Marker('class Other {')]\nclass Target { }", true];
        yield 'a quote in a heredoc' => ["\$a = <<<TEXT\n    it's a class Other {\n    TEXT;\nclass Target extends Base { }", true];
        yield 'a brace in a comment of the header' => ['class Target /* { */ extends Base { }', true];
        yield 'a brace in a line comment of the header' => ["class Target // {\n    extends Base { }", true];
        yield 'a comment before the name' => ['class /* the */ Target extends Base { }', true];
        yield 'an anonymous class first' => ["\$a = new class extends One { };\nclass Target extends Base { }", true];
        yield 'a class constant and a brace first' => ["if (One::class instanceof Two) { }\nclass Target extends Base { }", true];
        yield 'markup first' => ["?><p class = \"a\">don't {</p><?php\nclass Target extends Base { }", true];
        yield 'a pattern of paths' => ["\$a = 'src/*.php';\nclass Target extends Base { }", true];
        yield 'keywords in capitals' => ['FINAL CLASS Target EXTENDS Base { }', true];
        yield 'a file that is cut' => ['class Target extends Base', true];
        yield 'keywords without a type' => ["return ['class' => One::class, 'enum' => 'a'];", false];
        yield 'a type in a comment only' => ["// class Target {\nreturn 1;", false];
    }

    #[Test]
    #[DataProvider('sources')]
    public function theHeaderSaysWhatTheWholeFileSays(string $code, bool $declares): void
    {
        $path = $this->temporaryDirectory() . '/Target.php';
        file_put_contents($path, "<?php\n\nnamespace App;\n\nuse Vendor\\Base;\n\n{$code}\n");

        $whole = self::headers([$path], members: true);

        self::assertSame($declares ? ['App\\Target'] : [], array_keys($whole));
        self::assertEquals($whole, self::headers([$path], members: false));
    }

    #[Test]
    public function theHeadersOfThisPackageSayWhatItsFilesSay(): void
    {
        $paths = [self::projectRoot() . '/src', self::projectRoot() . '/tests'];

        self::assertEquals(self::headers($paths, members: true), self::headers($paths, members: false));
    }

    #[Test]
    public function membersStayEmptyAndTheirAttributesUnseen(): void
    {
        $path = self::fixturePath('AttributedClass.php');
        $class = new FileScanner(members: false)->scan([$path])->getClass(self::fixtureClass('AttributedClass'));

        self::assertInstanceOf(ClassMetadata::class, $class);
        self::assertSame([[], [], []], [$class->methods, $class->properties, $class->traits]);
        self::assertNotSame([], new FileScanner()->scan([$path])->getClass(self::fixtureClass('AttributedClass'))?->methods);
    }

    #[Test]
    public function aCacheKeepsTheTwoScansApart(): void
    {
        $cache = new MemoryCacheStrategy();
        $path = self::fixturePath('AttributedClass.php');
        $methods = static fn(bool $members): int => count(new FileScanner(members: $members)
            ->setCacheStrategy($cache)
            ->scan([$path])
            ->getClass(self::fixtureClass('AttributedClass'))->methods ?? []);

        self::assertSame(0, $methods(false));
        self::assertGreaterThan(0, $methods(true));
        self::assertSame(0, $methods(false));
    }

    #[Test]
    public function aFileIsRefusedByItsTextBeforeAnyFilterSeesItsClass(): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents($directory . '/Marked.php', "<?php\nnamespace App;\nuse Vendor\\Marker as M;\n#[M]\nclass Marked {}");
        file_put_contents($directory . '/Mentioned.php', "<?php\nnamespace App;\n#[Other]\nclass Mentioned { /* Marker */ }");
        file_put_contents($directory . '/Plain.php', "<?php\nnamespace App;\nclass Plain {}");
        $recorder = new RecordingFilter();

        $result = new FileScanner()->addFilter($recorder)->addFilter(new AttributeFilter('Vendor\\Marker'))->scan([$directory]);

        self::assertSame(['App\\Marked'], array_keys($result->getClasses()));
        self::assertEqualsCanonicalizing(['Marked', 'Mentioned'], $recorder->asked, 'the text of Plain.php names no Marker');
    }

    #[Test]
    public function theTextRefusesNothingThatAFilterWouldKeep(): void
    {
        $paths = [self::fixturePath()];

        foreach ([new AttributeFilter(SampleAttribute::class), new InterfaceFilter(self::fixtureClass('SampleInterface'))] as $filter) {
            $kept = array_filter(new FileScanner()->scan($paths)->getClasses(), $filter->accept(...));

            self::assertNotSame([], $kept);
            self::assertEquals($kept, new FileScanner()->addFilter($filter)->scan($paths)->getClasses());
        }
    }

    /**
     * @param list<string> $paths
     *
     * @return array<string, list<mixed>> Everything that is said before the body of a type
     */
    private static function headers(array $paths, bool $members): array
    {
        return array_map(
            static fn(ClassMetadata $class): array => [
                $class->filePath, $class->namespace, $class->shortName, $class->isFinal, $class->isAbstract, $class->isReadonly,
                $class->isInterface, $class->isEnum, $class->isTrait, $class->interfaces, $class->parent, $class->attributes,
            ],
            new FileScanner(members: $members)->scan($paths)->getClasses(),
        );
    }
}
