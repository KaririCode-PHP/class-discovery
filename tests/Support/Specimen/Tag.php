<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Support\Specimen;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class Tag
{
    public function __construct(
        public string $name,
    ) {}
}
