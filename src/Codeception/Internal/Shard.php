<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\TestInterface;

/**
 * The part of the tests that one of several machines runs. Each machine deals all tests out the same way,
 * so what it takes for the others must only depend on the tests and on the reports that all of them have.
 */
final class Shard implements \Stringable
{
    /** @var non-empty-array<int, array{int, int, int}> microseconds, number of tests and position of each shard, in all suites up to now */
    private array $loads;

    public function __construct(private readonly int $number, private readonly int $total, private readonly ?TestTimes $times = null)
    {
        $this->loads = array_map(static fn(int $i) => [0, 0, $i], range(0, max(1, $total) - 1));
    }

    /**
     * Gives the longest groups of connected tests to the shard that has the least to do.
     *
     * @param TestInterface[] $tests
     * @return TestInterface[] in the order they were given
     */
    public function select(array $tests): array
    {
        $times = $this->times?->estimate($tests);
        $groups = array_map(static fn(array $group) => [$times ? array_sum(array_intersect_key($times, $group)) : count($group), $group], TestOrder::connected($tests));
        usort($groups, static fn(array $a, array $b) => $b[0] <=> $a[0]);
        $own = [];
        foreach ($groups as [$time, $group]) {
            [$load, $count, $shard] = min($this->loads);
            $this->loads[$shard] = [$load + $time, $count + count($group), $shard];
            if ($shard === $this->number - 1) {
                $own += $group;
            }
        }
        ksort($own);
        return array_values($own);
    }

    public function __toString(): string
    {
        return "$this->number/$this->total" . ($this->times ? ", balanced by the times of {$this->times->count()} tests" : '');
    }
}
