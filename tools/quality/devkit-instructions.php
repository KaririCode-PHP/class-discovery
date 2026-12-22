<?php

declare(strict_types=1);

/*
 * The workload of the lane class-discovery/opcache, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4): Devkit passes the number of passes in $argv[1]
 * and counts the instructions of one steady pass. A pass is one cold
 * FileScanner scan of 1,000 generated classes in ten directories, the corpus of
 * the README's scanner figures. The workload writes that corpus before its
 * passes and removes it after them, so the count follows the scanner's code and
 * not the size of this package's src/ (ADR-012). Each pass reads its result
 * (E-094), and a corpus not found whole fails the run.
 */

use KaririCode\ClassDiscovery\Core\Scanner\AttributeScanner;
use KaririCode\ClassDiscovery\Core\Scanner\FileScanner;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

const LANE_GROUPS = 10;
const LANE_CLASSES_PER_GROUP = 100;

function laneClassSource(int $group, int $number): string
{
    return <<<PHP
        <?php

        declare(strict_types=1);

        namespace Lane\\Corpus\\Group{$group};

        use Lane\\Support\\Marker;
        use Lane\\Support\\Route as Endpoint;

        #[Marker('service-{$number}')]
        final class Service{$number} extends \\Lane\\Support\\Service implements \\Countable
        {
            public const int NUMBER = {$number};

            private array \$calls = [];

            public function __construct(
                #[Marker('id')]
                private readonly int \$id = {$number},
                public string \$name = 'service-{$number}',
            ) {
            }

            #[Endpoint('/services/{$number}')]
            public function handle(array \$input): array
            {
                \$this->calls[] = \$input;

                return \$input;
            }

            public function count(): int
            {
                return count(\$this->calls);
            }
        }

        PHP;
}

function laneRemoveCorpus(string $corpus): void
{
    if (!is_dir($corpus)) {
        return;
    }

    for ($group = 0; $group < LANE_GROUPS; ++$group) {
        $directory = sprintf('%s/Group%d', $corpus, $group);
        foreach (glob($directory . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($directory)) {
            rmdir($directory);
        }
    }

    rmdir($corpus);
}

$passes = (int) ($argv[1] ?? 1);
$corpus = sys_get_temp_dir() . '/kariricode-class-discovery-lane';

// A corpus left by an interrupted run is written again, so both counted runs do the same work.
laneRemoveCorpus($corpus);
for ($group = 0; $group < LANE_GROUPS; ++$group) {
    $directory = sprintf('%s/Group%d', $corpus, $group);
    mkdir($directory, 0o700, true);
    for ($index = 0; $index < LANE_CLASSES_PER_GROUP; ++$index) {
        $number = $group * LANE_CLASSES_PER_GROUP + $index;
        file_put_contents(sprintf('%s/Service%d.php', $directory, $number), laneClassSource($group, $number));
    }
}

// devkit-instructions-attribute.php scans the same corpus for an attribute that one more class has.
$attribute = defined('LANE_ATTRIBUTE') ? constant('LANE_ATTRIBUTE') : null;
$expected = LANE_GROUPS * LANE_CLASSES_PER_GROUP;
if (is_string($attribute)) {
    file_put_contents($corpus . '/Group0/Rare.php', "<?php\n\nnamespace Lane\\Corpus\\Group0;\n\n#[\\{$attribute}]\nfinal class Rare {}\n");
    $expected = 1;
}

$found = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    $found += is_string($attribute)
        ? new AttributeScanner()->scanForAttribute($attribute, [$corpus])->count()
        : new FileScanner()->scan([$corpus])->count();
}

laneRemoveCorpus($corpus);

if ($found !== $passes * $expected) {
    fwrite(STDERR, sprintf("The lane found %d classes in %d passes.\n", $found, $passes));
    exit(1);
}
