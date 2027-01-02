<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Core\Analyzer;

use KaririCode\ClassDiscovery\Contract\DiscoveryResult;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;

/**
 * The classes of a discovery result that implement each interface.
 *
 * Token mode reports the names that a declaration writes, and a class also
 * implements what its parent implements and what its interfaces extend. The
 * index follows those names. A type that the result holds is read from its
 * metadata, so no scanned class is loaded; one that it does not hold, such
 * as an interface of a package, is asked to PHP, which loads that type.
 *
 * Preconditions: The result covers every directory that may hold an implementation and has no errors, because a class that the scan left out is missing here as well. An abstract class, a trait or an enum is nobody's implementation.
 *
 * Thread-safety: Immutable value; building one uses no shared state.
 *
 * Side effects: The autoloader runs for the parents and interfaces that the result does not hold.
 *
 * References: ADR-014; SPEC-001
 *
 * Example:
 *
 * ```php
 * // illustrative — reads files or directories of your application
 * use KaririCode\ClassDiscovery\Core\Analyzer\ImplementationIndex;
 * use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
 *
 * $index = ImplementationIndex::of(new FileScanner(members: false)->scan(['src/']));
 * $index->implementationsOf(PaymentGateway::class); // ['App\Payment\StripeGateway']
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ClassDiscovery\Core\Analyzer\ImplementationIndex;
 * use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;
 * use KaririCode\ClassDiscovery\Core\Result\DiscoveryResult;
 *
 * $port = new ClassMetadata(name: 'Rates', filePath: 'Rates.php', namespace: '', shortName: 'Rates', isInterface: true);
 * $http = new ClassMetadata(name: 'HttpRates', filePath: 'HttpRates.php', namespace: '', shortName: 'HttpRates', interfaces: ['Rates']);
 * $index = ImplementationIndex::of(new DiscoveryResult(['Rates' => $port, 'HttpRates' => $http]));
 *
 * assert($index->implementationsOf('Rates') === ['HttpRates']);
 * ```
 *
 * @since 4.0.0
 *
 * @api
 */
final readonly class ImplementationIndex
{
    /**
     * @param array<string, non-empty-list<string>> $implementations Interface => the classes that implement it, both by name
     */
    private function __construct(
        public array $implementations,
    ) {}

    public static function of(DiscoveryResult $found): self
    {
        $classes = $found->getClasses();
        $known = [];
        $implementations = [];

        foreach ($classes as $name => $class) {
            if ($class->isInterface || $class->isAbstract || $class->isTrait || $class->isEnum) {
                continue;
            }

            foreach (array_keys(self::interfacesOf(type: $name, classes: $classes, known: $known)) as $interface) {
                $implementations[$interface][] = $name;
            }
        }

        ksort($implementations, SORT_STRING);

        return new self(array_map(self::inOrder(...), $implementations));
    }

    /**
     * @return list<string> By name; empty when no class of the result implements it
     */
    public function implementationsOf(string $interface): array
    {
        return $this->implementations[$interface] ?? [];
    }

    /**
     * @param array<string, ClassMetadata>       $classes
     * @param array<string, array<string, true>> $known   What was found for each type, filled here
     *
     * @return array<string, true> The interfaces of the type, without the type itself
     */
    private static function interfacesOf(string $type, array $classes, array &$known): array
    {
        if (isset($known[$type])) {
            return $known[$type];
        }

        // A type that leads back to itself does not load in PHP; here it ends.
        $known[$type] = [];
        $class = $classes[$type] ?? null;

        if ($class === null) {
            return $known[$type] = self::interfacesOfLoaded($type);
        }

        $interfaces = $class->parent === null ? [] : self::interfacesOf(type: $class->parent, classes: $classes, known: $known);

        foreach ($class->interfaces as $interface) {
            $interfaces += [$interface => true] + self::interfacesOf(type: $interface, classes: $classes, known: $known);
        }

        return $known[$type] = $interfaces;
    }

    /**
     * @return array<string, true> Empty for a type that the autoloader does not find, such as one of a package that is not installed
     */
    private static function interfacesOfLoaded(string $type): array
    {
        $names = class_exists($type) || interface_exists($type) ? class_implements($type) : false;

        return array_fill_keys($names === false ? [] : $names, true);
    }

    /**
     * @param non-empty-list<string> $names
     *
     * @return non-empty-list<string>
     */
    private static function inOrder(array $names): array
    {
        sort($names, SORT_STRING);

        return $names;
    }
}
