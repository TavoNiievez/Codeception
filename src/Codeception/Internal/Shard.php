<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Test\Cest;
use Codeception\Test\Descriptor;
use Codeception\Test\TestCaseWrapper;
use Codeception\TestInterface;

/**
 * The part of the tests that one of several machines runs. Each machine deals all tests out the same way,
 * so what it takes for the others must only depend on the tests and on the reports that all of them have.
 */
final class Shard implements \Stringable
{
    /** @var non-empty-array<int, array{int, int, int}> time, number of tests and position of each shard, in all suites up to now */
    private array $loads;

    /** @var array<string, array<int, int>> shards that run the tests of earlier suites, by signature */
    private array $dealt = [];

    private ?SuiteLinks $links = null;

    /** @var array<string, int> shards of linked tests in earlier suites */
    private array $linked = [];

    /** The same on all machines that have dealt the tests out in the same way. */
    private string $plan = '';

    public function __construct(private readonly int $number, private readonly int $total, private readonly ?TestTimes $times = null)
    {
        $this->loads = array_map(static fn(int $i) => [0, 0, $i], range(0, max(1, $total) - 1));
    }

    /** @param string[] $directories of the suites that are run, in their order, once for each environment */
    public function announce(array $directories): void
    {
        $this->links = count($directories) > 1 ? new SuiteLinks($directories) : null;
        $this->linked = [];
    }

    /**
     * Gives the longest groups of connected tests to the shard that has the least to do.
     *
     * @param TestInterface[] $tests
     * @return TestInterface[] in the order they were given
     */
    public function select(array $tests): array
    {
        $tests = array_values($tests);
        $times = $this->times ? $this->times->estimate($tests) : array_map(Repetition::timesOf(...), $tests);
        $groups = [];
        foreach ($this->groups($tests, $times) as $group) {
            $groups[] = [self::sum($times, $group), $group];
        }
        usort($groups, static fn(array $a, array $b) => $b[0] <=> $a[0]);
        $own = $dealt = [];
        $plan = [];
        foreach ($groups as [$time, $group]) {
            $links = array_unique(array_filter(array_map($this->linkOf(...), $group), is_string(...)));
            $known = array_intersect_key($this->linked, array_flip($links));
            $shard = $known ? min($known) : $this->shardOfDependencies($group) ?? min($this->loads)[2];
            $this->linked += array_fill_keys($links, $shard);
            $this->loads[$shard] = [$this->loads[$shard][0] + $time, $this->loads[$shard][1] + count($group), $shard];
            foreach ($group as $i => $test) {
                $dealt[Descriptor::getTestSignature($test)][$shard] = $shard;
                $plan[] = "$shard $i " . Descriptor::getTestSignature($test);
            }
            if ($shard === $this->number - 1) {
                $own += $group;
            }
        }
        $this->dealt = $dealt + $this->dealt;
        $this->plan = hash('xxh32', $this->plan . implode("\n", $plan));
        ksort($own);
        return array_values($own);
    }

    /**
     * Setting up a class takes time on each machine, and tests of a Cest share an object. So their tests stay together,
     * unless this is more than a machine should do. Then they are cut into as few pieces as possible.
     *
     * @param array<int, TestInterface> $tests
     * @param array<int, int> $times
     * @return list<array<int, TestInterface>>
     */
    private function groups(array $tests, array $times): array
    {
        $share = max(1, intdiv(array_sum($times), $this->total));
        $groups = [];
        foreach (TestOrder::connected($tests, self::familyOf(...), $this->linkOf(...)) as $family) {
            $links = array_unique(array_filter(array_map($this->linkOf(...), $family), is_string(...)));
            if (count($links) < 2 && self::sum($times, $family) <= $share) {
                $groups[] = $family;
                continue;
            }
            // tests that are linked may have to go to different shards
            $free = [];
            foreach (TestOrder::connected($family, $this->linkOf(...)) as $group) {
                array_any($group, fn(TestInterface $test) => $this->linkOf($test) !== null) ? $groups[] = $group : $free[] = $group;
            }
            if ($free) {
                $time = array_sum(array_map(static fn(array $group) => self::sum($times, $group), $free));
                array_push($groups, ...self::cut($free, $times, max(1, (int) ceil($time / $share))));
            }
        }
        return $groups;
    }

    private function linkOf(TestInterface $test): ?string
    {
        return $this->links?->of($test);
    }

    /**
     * @param array<int, int> $times
     * @param array<int, TestInterface> $group
     */
    private static function sum(array $times, array $group): int
    {
        $sum = 0;
        foreach ($group as $i => $_) {
            $sum += $times[$i];
        }
        return $sum;
    }

    private static function familyOf(TestInterface $test): ?string
    {
        static $hasFixtures = [];
        return match (true) {
            $test instanceof Cest => $test->getTestInstance()::class,
            $test instanceof TestCaseWrapper => ($hasFixtures[$test->className()] ??= ClassFixtures::exist($test->className())) ? $test->className() : null,
            default => null,
        };
    }

    /**
     * @param list<array<int, TestInterface>> $groups
     * @param array<int, int> $times
     * @return list<array<int, TestInterface>>
     */
    private static function cut(array $groups, array $times, int $pieces): array
    {
        $total = array_sum(array_map(static fn(array $group) => self::sum($times, $group), $groups));
        $cut = [];
        $time = 0;
        foreach ($groups as $group) {
            $own = self::sum($times, $group);
            // the middle of a group decides to which piece it belongs
            $piece = $total ? min($pieces - 1, intdiv((2 * $time + $own) * $pieces, 2 * $total)) : 0;
            $cut[$piece] = ($cut[$piece] ?? []) + $group;
            $time += $own;
        }
        return array_values($cut);
    }

    /**
     * Tests may depend on those of earlier suites.
     *
     * @param array<int, TestInterface> $group
     */
    private function shardOfDependencies(array $group): ?int
    {
        $own = array_fill_keys(array_map(Descriptor::getTestSignature(...), $group), true);
        $shards = null;
        foreach ($group as $test) {
            foreach (TestOrder::dependenciesOf($test) as $name) {
                if (isset($own[$name]) || !isset($this->dealt[$name])) {
                    continue;
                }
                // without a common one, the test fails as it misses the others
                $shards = array_intersect_key($shards ?? $this->dealt[$name], $this->dealt[$name]) ?: $shards;
            }
        }
        return $shards ? min($shards) : null;
    }

    public function __toString(): string
    {
        return "[Shard $this->number/$this->total] plan $this->plan" . ($this->times ? ", balanced by the times of {$this->times->count()} tests" : '');
    }
}
