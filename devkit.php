<?php

declare(strict_types=1);

// KaririCode Devkit (kcode) installs the toolchain into .kcode/ and runs it
// with the configs committed at the root (ADR-010). Exact versions keep a
// gate result reproducible from the commit that produced it (§32).
// psr/simple-cache is not a tool: the tests and the analysers need it for
// Integration\CacheBridge, which users enable by installing a PSR-16 cache.
return [
    // Spec 4.6 §13.4: the README's performance figures rest on this workload;
    // kcode perf:cachegrind gates its instructions against the baseline.
    'performance' => [
        'benchmarks' => [
            'class-discovery' => ['script' => 'tools/quality/devkit-instructions.php'],
            'attribute-scan' => ['script' => 'tools/quality/devkit-instructions-attribute.php'],
        ],
        'modes' => ['opcache'],
        'tolerance' => 0.01,
        'instruction_baseline' => 'tools/quality/devkit-instructions.json',
    ],
    'quality_profile' => 'kariricode',
    'root_configs' => true,
    'tools' => [
        'phpunit' => '11.5.56',
        'phpstan' => '2.3.7',
        'psalm' => '6.19.1',
        'php-cs-fixer' => '3.95.27',
        'infection/infection' => '0.35.5',
        'phpstan/phpstan-phpunit' => '2.1.4',
        'tomasvotruba/cognitive-complexity' => '1.2.0',
        'psr/simple-cache' => '3.0.0',
    ],
];
