<?php

declare(strict_types=1);

namespace Codeception\Attribute;

#[\Attribute(\Attribute::TARGET_METHOD)]
final readonly class Retry
{
    public function __construct(int $maxAttempts)
    {
    }
}
