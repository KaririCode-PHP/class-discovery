<?php

declare(strict_types=1);

/**
 * Discovery competition: one process per package, scenario and round.
 *
 *   composer install --working-dir=benchmarks/competition
 *   php benchmarks/competition/run.php [--directory=DIR] [--rounds=5] [--only="Name;Name"]
 *
 * The directory scanned is the code of the packages that compete, pinned by
 * composer.lock, unless another is given. KCD_PACKAGE=DIR measures another
 * checkout of this package, such as the last release.
 *
 * The order rotates on every round, and the table keeps the fastest sample:
 * noise on a shared machine only adds time. Results hold for one machine and
 * one set of versions; compare columns, not runs.
 */

namespace Bench;

require (getenv('KCD_PACKAGE') ?: dirname(__DIR__, 2)) . '/vendor/autoload.php';
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/engines.php';

const SCENARIOS = ['names', 'attribute', 'members'];
const SAMPLES = 7;

/** Milliseconds of each sample, one per line, then how many types were found. */
function measure(string $name, string $scenario, string $directory): void
{
    $operation = engines()[$name][$scenario] ?? null;

    if ($operation === null) {
        return;
    }

    $operation($directory, \Attribute::class);

    for ($sample = 0; $sample < SAMPLES; $sample++) {
        $start = hrtime(true);
        $found = $operation($directory, \Attribute::class);
        echo (hrtime(true) - $start) / 1e6, "\n";
    }

    echo $found, "\n";
}

/** @return array{milliseconds: ?float, found: int} */
function sample(string $name, string $scenario, string $directory): array
{
    $command = [PHP_BINARY, '-d', 'opcache.enable_cli=1', '-d', 'opcache.jit=disable', __FILE__, '--measure', $name, $scenario, $directory];
    $process = proc_open($command, [1 => ['pipe', 'w']], $pipes);
    $lines = array_filter(explode("\n", (string) stream_get_contents($pipes[1])), static fn(string $line): bool => $line !== '');

    if (proc_close($process) !== 0) {
        throw new \RuntimeException("{$name}, {$scenario} failed.");
    }

    $found = (int) array_pop($lines);

    return ['milliseconds' => $lines === [] ? null : min(array_map(floatval(...), $lines)), 'found' => $found];
}

if (($argv[1] ?? '') === '--measure') {
    measure($argv[2], $argv[3], $argv[4]);
    exit;
}

$options = getopt('', ['directory:', 'rounds:', 'only:']);
$directory = (string) realpath((string) ($options['directory'] ?? __DIR__ . '/vendor'));
$names = isset($options['only']) ? explode(';', (string) $options['only']) : array_keys(engines());
$best = [];

for ($round = 0, $rounds = (int) ($options['rounds'] ?? 5); $round < $rounds; $round++) {
    $shift = $round % count($names);

    foreach (SCENARIOS as $scenario) {
        foreach ([...array_slice($names, $shift), ...array_slice($names, 0, $shift)] as $name) {
            $result = sample(name: $name, scenario: $scenario, directory: $directory);

            if ($result['milliseconds'] !== null) {
                $best[$name][$scenario] = min($best[$name][$scenario] ?? $result, $result);
            }
        }
    }
}

echo 'PHP ', PHP_VERSION, ', OPcache on, JIT off; ', iterator_count(phpFiles($directory)), " files\n\n| Package | names | attribute | members |\n|---|---:|---:|---:|\n";
$cell = static fn(?array $result): string => $result === null ? '—' : sprintf('%.1f ms (%d)', $result['milliseconds'], $result['found']);

foreach ($names as $name) {
    echo "| {$name} | ", implode(' | ', array_map(static fn(string $scenario): string => $cell($best[$name][$scenario] ?? null), SCENARIOS)), " |\n";
}
