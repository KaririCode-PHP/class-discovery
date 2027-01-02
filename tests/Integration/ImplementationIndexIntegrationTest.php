<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Integration;

use KaririCode\ClassDiscovery\Contract\Scanner;
use KaririCode\ClassDiscovery\Core\Analyzer\ImplementationIndex;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
use KaririCode\ClassDiscovery\Core\Scanner\ReflectionScanner;
use KaririCode\ClassDiscovery\Tests\FixturePaths;
use KaririCode\ClassDiscovery\Tests\TemporaryDirectories;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The index over what the scanners report, where token mode gives the names
 * that a declaration writes and reflection mode the complete list.
 */
final class ImplementationIndexIntegrationTest extends TestCase
{
    use FixturePaths;
    use TemporaryDirectories;

    #[Test]
    public function followsTheHierarchyWithoutLoadingTheScannedClasses(): void
    {
        $directory = $this->temporaryDirectory();
        $namespace = 'Index' . bin2hex(random_bytes(4));
        $types = [
            'Orders' => 'interface Orders extends \\Countable {}',
            'Repository' => 'abstract class Repository implements Orders {}',
            'SqlOrders' => 'final class SqlOrders extends Repository {}',
        ];
        foreach ($types as $name => $declaration) {
            file_put_contents("{$directory}/{$name}.php", "<?php\nnamespace {$namespace};\n{$declaration}\n");
        }

        $index = ImplementationIndex::of(new FileScanner(members: false)->scan([$directory]));

        self::assertSame(
            [\Countable::class => ["{$namespace}\\SqlOrders"], "{$namespace}\\Orders" => ["{$namespace}\\SqlOrders"]],
            $index->implementations,
        );
        self::assertFalse(class_exists("{$namespace}\\SqlOrders", false));
    }

    #[Test]
    #[DataProvider('scanners')]
    public function everyScannerGivesTheSameImplementations(Scanner $scanner): void
    {
        $index = ImplementationIndex::of($scanner->scan([self::fixturePath()]));

        self::assertSame(
            [self::fixtureClass('ChildClass'), self::fixtureClass('SampleClass')],
            $index->implementationsOf(self::fixtureClass('SampleInterface')),
        );
    }

    /**
     * @return iterable<string, array{Scanner}>
     */
    public static function scanners(): iterable
    {
        yield 'tokens' => [new FileScanner()];
        yield 'tokens of the header' => [new FileScanner(members: false)];
        yield 'reflection' => [new ReflectionScanner()];
    }
}
