<?php

declare(strict_types=1);

namespace Codeception\Internal;

/** What a single attempt to run a test has led to. Without retries there is only one. */
final readonly class Attempt
{
    /**
     * @param \Throwable[] $fails
     * @param \Throwable|null $fail the one of them that listeners get
     */
    public function __construct(public Status $status, public array $fails, public ?\Throwable $fail, public float $time, public int $assertions, public bool $isStarted)
    {
    }
}
