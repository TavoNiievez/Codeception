<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\TestInterface;

final readonly class Outcome
{
    /**
     * @param \Throwable[] $fails
     * @param \Throwable[] $retried failures of the attempts before this one
     */
    public function __construct(
        public TestInterface $test,
        public Status $status,
        public float $time,
        public int $assertions,
        public string $suite,
        public array $fails = [],
        public ?\Throwable $problemOfListener = null,
        public bool $isRetried = false,
        public array $retried = [],
    ) {
    }

    private function with(mixed ...$values): self
    {
        return new self(...$values + get_object_vars($this));
    }

    public function withError(\Throwable $error): self
    {
        return $this->with(status: Status::Error, fails: [...$this->fails, $error]);
    }

    public function withProblemOfListener(\Throwable $problem): self
    {
        return $this->with(problemOfListener: $problem);
    }

    /** @param \Throwable[] $retried */
    public function after(array $retried, float $time): self
    {
        return $this->with(retried: $retried, time: $time);
    }

    public function statusOf(\Throwable $fail): Status
    {
        return count($this->fails) === 1 ? $this->status : Status::of($fail);
    }

    public function softFailures(): int
    {
        return count(array_filter($this->test->getMetadata()->softFailures, static fn(\Throwable $fail) => Status::of($fail)->isDefect()));
    }

    public function getFail(): ?\Throwable
    {
        return $this->fails[0] ?? null;
    }
}
