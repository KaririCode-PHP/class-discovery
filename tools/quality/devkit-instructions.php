<?php

declare(strict_types=1);

/*
 * The workload behind the README's scanner figures, for kcode perf:cachegrind
 * (Spec 4.6 §13.4): Devkit passes the number of passes in $argv[1] and counts
 * the instructions of one steady pass. A pass is one cold FileScanner scan of
 * this package's src/, a fixed tree of files.
 */

use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$passes = (int) ($argv[1] ?? 1);
$source = dirname(__DIR__, 2) . '/src';

for ($pass = 0; $pass < $passes; ++$pass) {
    new FileScanner()->scan([$source]);
}
