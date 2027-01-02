<?php

declare(strict_types=1);

namespace Codeception\Attribute;

#[\Attribute(\Attribute::TARGET_METHOD)]
final readonly class Repeat
{
    public function __construct(int $times, int $failureThreshold = 1)
    {
    }
}
