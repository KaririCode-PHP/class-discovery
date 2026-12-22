<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Support;

use KaririCode\ClassDiscovery\Contract\ClassFilter;
use KaririCode\ClassDiscovery\Core\Result\ClassMetadata;

/** Accepts every class and remembers which ones it was asked about. */
final class RecordingFilter implements ClassFilter
{
    /** @var list<string> */
    public private(set) array $asked = [];

    public function accept(ClassMetadata $metadata): bool
    {
        $this->asked[] = $metadata->shortName;

        return true;
    }
}
