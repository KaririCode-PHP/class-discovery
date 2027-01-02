<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Unit\Core\Analyzer;

use KaririCode\ClassDiscovery\Core\Analyzer\ImplementationIndex;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
use KaririCode\ClassDiscovery\Tests\MetadataFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ImplementationIndexTest extends TestCase
{
    use MetadataFactory;

    #[Test]
    public function listsTheClassesOfEachInterfaceByName(): void
    {
        $index = self::indexOf(
            self::createClassMetadata(name: 'App\\StripeGateway', interfaces: ['App\\Refunds', 'App\\Gateway']),
            self::createClassMetadata(name: 'App\\AdyenGateway', interfaces: ['App\\Gateway']),
            self::createClassMetadata(name: 'App\\Refunds', isInterface: true),
            self::createClassMetadata(name: 'App\\Gateway', isInterface: true),
        );

        self::assertSame(
            ['App\\Gateway' => ['App\\AdyenGateway', 'App\\StripeGateway'], 'App\\Refunds' => ['App\\StripeGateway']],
            $index->implementations,
        );
        self::assertSame(['App\\AdyenGateway', 'App\\StripeGateway'], $index->implementationsOf('App\\Gateway'));
    }

    #[Test]
    public function aClassImplementsWhatItsParentsImplement(): void
    {
        $index = self::indexOf(
            self::createClassMetadata(name: 'App\\SqlOrders', parent: 'App\\SqlRepository'),
            self::createClassMetadata(name: 'App\\SqlRepository', isAbstract: true, parent: 'App\\Repository'),
            self::createClassMetadata(name: 'App\\Repository', isAbstract: true, interfaces: ['App\\Orders']),
            self::createClassMetadata(name: 'App\\Orders', isInterface: true),
        );

        self::assertSame(['App\\Orders' => ['App\\SqlOrders']], $index->implementations);
    }

    #[Test]
    public function aClassImplementsWhatItsInterfacesExtend(): void
    {
        $index = self::indexOf(
            self::createClassMetadata(name: 'App\\SystemClock', interfaces: ['App\\PreciseClock']),
            self::createClassMetadata(name: 'App\\PreciseClock', isInterface: true, interfaces: ['App\\Clock']),
            self::createClassMetadata(name: 'App\\Clock', isInterface: true, interfaces: ['App\\Service']),
            self::createClassMetadata(name: 'App\\Service', isInterface: true),
        );

        self::assertSame(
            ['App\\Clock' => ['App\\SystemClock'], 'App\\PreciseClock' => ['App\\SystemClock'], 'App\\Service' => ['App\\SystemClock']],
            $index->implementations,
        );
    }

    #[Test]
    #[DataProvider('typesThatCannotBeBuilt')]
    public function aTypeThatCannotBeBuiltImplementsNothing(ClassMetadata $type): void
    {
        self::assertSame([], self::indexOf($type)->implementations);
    }

    /**
     * @return iterable<string, array{ClassMetadata}>
     */
    public static function typesThatCannotBeBuilt(): iterable
    {
        yield 'an interface' => [self::createClassMetadata(isInterface: true, interfaces: ['App\\Port'])];
        yield 'an abstract class' => [self::createClassMetadata(isAbstract: true, interfaces: ['App\\Port'])];
        yield 'an enum' => [self::createClassMetadata(isEnum: true, interfaces: ['App\\Port'])];
        yield 'a trait' => [self::createClassMetadata(isTrait: true, interfaces: ['App\\Port'])];
    }

    #[Test]
    public function phpTellsTheInterfacesOfATypeOutsideTheResult(): void
    {
        $index = self::indexOf(
            self::createClassMetadata(name: 'App\\Report', interfaces: [\IteratorAggregate::class]),
            self::createClassMetadata(name: 'App\\Basket', parent: \SplObjectStorage::class),
        );

        self::assertSame(['App\\Report'], $index->implementationsOf(\IteratorAggregate::class));
        self::assertSame(['App\\Basket'], $index->implementationsOf(\Countable::class));
        self::assertSame(['App\\Basket', 'App\\Report'], $index->implementationsOf(\Traversable::class));
    }

    #[Test]
    public function aTypeThatIsNotInstalledAddsItsOwnNameOnly(): void
    {
        $index = self::indexOf(
            self::createClassMetadata(name: 'App\\Exporter', parent: 'Vendor\\MissingBase', interfaces: ['Vendor\\MissingPort']),
        );

        self::assertSame(['Vendor\\MissingPort' => ['App\\Exporter']], $index->implementations);
    }

    #[Test]
    public function aHierarchyThatLeadsBackToItselfEnds(): void
    {
        $index = self::indexOf(
            self::createClassMetadata(name: 'App\\Chicken', parent: 'App\\Egg', interfaces: ['App\\Animal']),
            self::createClassMetadata(name: 'App\\Egg', parent: 'App\\Chicken', interfaces: ['App\\Food']),
        );

        self::assertSame(['App\\Chicken'], $index->implementationsOf('App\\Animal'));
        self::assertSame(['App\\Chicken', 'App\\Egg'], $index->implementationsOf('App\\Food'));
    }

    #[Test]
    public function anInterfaceThatNoClassImplementsHasAnEmptyList(): void
    {
        $index = self::indexOf(self::createClassMetadata(name: 'App\\Clock', isInterface: true));

        self::assertSame([], $index->implementationsOf('App\\Clock'));
        self::assertSame([], $index->implementationsOf('App\\Unknown'));
    }

    private static function indexOf(ClassMetadata ...$types): ImplementationIndex
    {
        $classes = [];
        foreach ($types as $type) {
            $classes[$type->name] = $type;
        }

        return ImplementationIndex::of(new DiscoveryResult($classes));
    }
}
