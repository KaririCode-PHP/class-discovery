<?php

declare(strict_types=1);

namespace Bench;

use Composer\ClassMapGenerator\ClassMapGenerator;
use Ergebnis\Classy;
use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;
use League\ConstructFinder\ConstructFinder;
use Nette\Loaders\RobotLoader;
use Spatie\StructureDiscoverer\Discover;

/**
 * What each package is asked for: `names` finds every type of the directory,
 * `members` reads its methods and properties too, and `attribute` finds the
 * types that carry an attribute. Every call starts from nothing, without a
 * cache, and returns how many types it found.
 *
 * @return array<string, array{names: \Closure(string): int, members?: \Closure(string): int, attribute?: \Closure(string, class-string): int}>
 */
function engines(): array
{
    return [
        'KaririCode' => [
            'names' => static fn(string $directory): int => count(new FileScanner(members: false)->scan([$directory])->getClasses()),
            'members' => static fn(string $directory): int => count(new FileScanner()->scan([$directory])->getClasses()),
            'attribute' => static fn(string $directory, string $attribute): int => count(new AttributeScanner()->discover($attribute, [$directory])),
        ],
        'Spatie' => [
            'names' => static fn(string $directory): int => count(Discover::in($directory)->withoutChains()->get()),
            'attribute' => static fn(string $directory, string $attribute): int => count(Discover::in($directory)->withoutChains()->withAttribute($attribute)->get()),
        ],
        'Composer' => [
            'names' => static fn(string $directory): int => count(ClassMapGenerator::createMap($directory)),
        ],
        'Nette' => [
            'names' => static function (string $directory): int {
                $loader = new RobotLoader();
                $loader->addDirectory($directory);
                $loader->rebuild();

                return count($loader->getIndexedClasses());
            },
        ],
        'League' => [
            'names' => static fn(string $directory): int => count(ConstructFinder::locatedIn($directory)->findAllNames()),
        ],
        'Classy' => [
            'names' => static fn(string $directory): int => count(
                new Classy\Collector\DefaultConstructFromFinderCollector(new Classy\Collector\PhpTokenTokenizeConstructFromSourceCollector())
                    ->collectFromFinder(phpFiles($directory)),
            ),
        ],
    ];
}

/** @return \Generator<\SplFileInfo> The files for the package that leaves finding them to its caller. */
function phpFiles(string $directory): \Generator
{
    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
            yield $file;
        }
    }
}
