<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Integration;

use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;
use KaririCode\ClassDiscovery\Enum\Visibility;
use KaririCode\ClassDiscovery\Tests\TemporaryDirectories;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Member parsing in token mode, against PHP's own semantics (what Reflection reports).
 */
final class ClassBodyMembersTest extends TestCase
{
    use TemporaryDirectories;

    private const string MEMBERS = <<<'PHP'
        namespace T;
        use Lib\{Logged, Traced};
        use Lib\Concerns\{Timestamps, SoftDeletes};
        abstract class Members
        {
            use Timestamps, SoftDeletes;
            use \Lib\Concerns\Audits { audit as protected record; }

            #[Traced] #[Logged]
            public const LIMIT = 10;

            #[Traced]
            public static int $count = 0, $peak;

            protected array $matrix = [[1, 2], [3, 4]], $empty = [];

            private ?string $tight=null;

            #[Traced] #[Logged]
            abstract protected function template(): void;

            public function plain(): void {}

            final public static function make(): void {}

            public function __CONSTRUCT(#[Logged] #[Traced] private readonly int $id, public array $tags = ['a', 'b']) {}
        }
        PHP;

    /** @return iterable<string, array{string, string}> The name of a class and its code */
    public static function classes(): iterable
    {
        yield 'every form of member' => ['MemberForms', <<<'PHP'
            class MemberForms
            {
                public const array LIMITS = ['a' => [1, 2], 'b' => [3]];

                #[Marked]
                public int $first = 1, $second, $third = 3;

                /** @var array<string, list<int>> */
                protected static array $table = ['x' => [1, 2], 'y' => [3]];

                private ?string $untouched;

                public private(set) string $narrow = 'a';

                public string $hooked = 'h' {
                    get => $this->hooked . '}';
                    set(string $value) {
                        $this->hooked = trim($value);
                    }
                }

                final protected int $last = 0;

                public function __construct(
                    #[Marked]
                    private readonly array $options = ['k' => [1, 2]],
                    protected string $name = 'n',
                    int $plain = 0,
                ) {}

                /** @return list<string> */
                final public static function &reference(): array
                {
                    $text = implode(',', array_keys(self::$table));
                    $text = "{$text} and }";
                    $closure = static function (int $inner = 1): int { return $inner; };

                    $list = [$text, (string) $closure()];

                    return $list;
                }

                #[Marked]
                protected function afterAll(): void {}

                private function hidden(): void {}
            }
            PHP];
        yield 'a readonly class, whose properties do not say it' => ['ReadonlyForms', <<<'PHP'
            final readonly class ReadonlyForms
            {
                public int $declared;

                public function __construct(
                    public string $promoted = 'p',
                ) {
                    $this->declared = 1;
                }
            }
            PHP];
    }

    #[Test]
    #[DataProvider('classes')]
    public function tokensGiveTheMembersThatReflectionGives(string $name, string $code): void
    {
        $path = $this->temporaryDirectory() . "/{$name}.php";
        file_put_contents($path, "<?php\n\nnamespace KaririCode\\ClassDiscovery\\Tests\\Compared;\n\nuse Vendor\\Marked;\n\n{$code}\n");
        require $path;
        $class = "KaririCode\\ClassDiscovery\\Tests\\Compared\\{$name}";

        $tokens = new FileScanner()->scan([$path])->getClass($class);
        $reflection = new ReflectionScanner()->scan([$path])->getClass($class);

        self::assertNotNull($tokens);
        self::assertNotNull($reflection);
        self::assertEqualsCanonicalizing(self::describe($reflection), self::describe($tokens));
    }

    /** @return list<string> One line per member, with all that both modes know of it */
    private static function describe(ClassMetadata $class): array
    {
        $lines = [];

        foreach ($class->methods as $method) {
            $lines[] = json_encode([$method->name, $method->visibility, $method->isStatic, $method->isAbstract, array_keys($method->attributes)], JSON_THROW_ON_ERROR);
        }

        foreach ($class->properties as $property) {
            $lines[] = json_encode([
                '$' . $property->name, $property->visibility, $property->isReadonly, $property->isStatic,
                $property->isPromoted || $property->hasDefault, $property->isPromoted, array_keys($property->attributes),
            ], JSON_THROW_ON_ERROR);
        }

        return $lines;
    }

    #[Test]
    public function traitListsAndAdaptationBlocksAreResolved(): void
    {
        self::assertSame(
            ['Lib\\Concerns\\Timestamps', 'Lib\\Concerns\\SoftDeletes', 'Lib\\Concerns\\Audits'],
            $this->members()->traits,
        );
    }

    #[Test]
    public function methodsCarryModifiersAndEveryAttributeGroup(): void
    {
        $methods = $this->members()->methods;

        self::assertSame(['template', 'plain', 'make', '__CONSTRUCT'], array_keys($methods));
        self::assertSame(Visibility::Protected, $methods['template']->visibility);
        self::assertTrue($methods['template']->isAbstract);
        self::assertSame(['Lib\\Traced', 'Lib\\Logged'], array_keys($methods['template']->attributes));
        self::assertFalse($methods['plain']->isAbstract);
        self::assertFalse($methods['plain']->isStatic);
        self::assertSame([], $methods['plain']->attributes);
        self::assertTrue($methods['make']->isStatic);
        self::assertSame(Visibility::Public, $methods['make']->visibility);
    }

    #[Test]
    public function constantsAndTheirAttributesAreNotMembersOfTheNextDeclaration(): void
    {
        $meta = $this->members();

        self::assertArrayNotHasKey('LIMIT', $meta->properties);
        self::assertSame(['Lib\\Traced'], array_keys($meta->properties['count']->attributes));
    }

    #[Test]
    public function multiPropertyDeclarationsShareModifiersAndAttributes(): void
    {
        $properties = $this->members()->properties;

        foreach (['count', 'peak'] as $name) {
            self::assertTrue($properties[$name]->isStatic, $name);
            self::assertSame(Visibility::Public, $properties[$name]->visibility, $name);
            self::assertSame(['Lib\\Traced'], array_keys($properties[$name]->attributes), $name);
        }
        self::assertTrue($properties['count']->hasDefault);
        self::assertFalse($properties['peak']->hasDefault);
    }

    #[Test]
    public function defaultsWithNestedCommasDoNotSplitTheDeclaration(): void
    {
        $properties = $this->members()->properties;

        self::assertSame(Visibility::Protected, $properties['matrix']->visibility);
        self::assertTrue($properties['matrix']->hasDefault);
        self::assertSame(Visibility::Protected, $properties['empty']->visibility);
        self::assertTrue($properties['empty']->hasDefault);
        self::assertTrue($properties['tight']->hasDefault, 'a default without spaces around =');
        self::assertSame(Visibility::Private, $properties['tight']->visibility);
    }

    #[Test]
    public function constructorNameIsCaseInsensitiveAndPromotesItsParameters(): void
    {
        $properties = $this->members()->properties;

        self::assertTrue($properties['id']->isPromoted);
        self::assertTrue($properties['id']->isReadonly);
        self::assertSame(Visibility::Private, $properties['id']->visibility);
        self::assertSame(['Lib\\Logged', 'Lib\\Traced'], array_keys($properties['id']->attributes));
        self::assertTrue($properties['tags']->isPromoted);
        self::assertFalse($properties['tags']->isReadonly);
        self::assertSame(Visibility::Public, $properties['tags']->visibility);
    }

    #[Test]
    public function readonlyClassMakesPromotedPropertiesReadonly(): void
    {
        $readonly = $this->scanSource('Value', "namespace T;\nfinal readonly class Value\n{\n    public function __construct(public int \$a, private string \$b,) {}\n}");
        $plain = $this->scanSource('Plain', "namespace T;\nfinal class Plain\n{\n    public function __construct(private int \$x) {}\n}");

        self::assertSame(['a', 'b'], array_keys($readonly->properties), 'a trailing comma adds no parameter');
        self::assertTrue($readonly->properties['a']->isReadonly);
        self::assertTrue($readonly->properties['b']->isReadonly);
        self::assertTrue($plain->properties['x']->isPromoted, 'first parameter right after the parenthesis');
        self::assertFalse($plain->properties['x']->isReadonly);
    }

    #[Test]
    public function interfaceMethodsAreAbstractLikeInReflection(): void
    {
        $port = $this->scanSource('Port', "namespace T;\ninterface Port\n{\n    public function send(): void;\n}");

        self::assertTrue($port->methods['send']->isAbstract);
    }

    #[Test]
    public function enumCasesAndTheirAttributesStayOutOfMembers(): void
    {
        $enum = $this->scanSource('Status', "namespace T;\nenum Status\n{\n    #[Label]\n    case On;\n\n    public function label(): string { return 'on'; }\n}");

        self::assertSame(['label'], array_keys($enum->methods));
        self::assertSame([], $enum->methods['label']->attributes);
        self::assertSame([], $enum->properties);
    }

    #[Test]
    public function truncatedBodyNeitherCrashesNorWarns(): void
    {
        $broken = $this->scanSource('Broken', "namespace T;\nfinal class Broken\n{\n    public function run(): void\n    {\n        \$x = [1, 2");

        self::assertSame('T\\Broken', $broken->name);
    }

    private function members(): ClassMetadata
    {
        return $this->scanSource('Members', self::MEMBERS);
    }

    private function scanSource(string $shortName, string $body): ClassMetadata
    {
        $file = $this->temporaryDirectory() . "/{$shortName}.php";
        file_put_contents($file, "<?php\n\ndeclare(strict_types=1);\n\n{$body}\n");

        $classes = array_values(new FileScanner()->scan([$file])->getClasses());
        self::assertCount(1, $classes);

        return $classes[0];
    }
}
