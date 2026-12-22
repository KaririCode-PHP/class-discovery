<?php

declare(strict_types=1);

namespace KaririCode\ClassDiscovery\Tests\Support\Specimen;

#[Tag('first')]
#[Tag('second')]
#[Tag('third')]
final class RepeatedAttribute
{
    #[Tag('get'), Tag('head')]
    public function run(): void {}
}
