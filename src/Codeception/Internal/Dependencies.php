<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Test\Descriptor;
use Codeception\TestInterface;

/** Finds the tests that were not selected, although selected ones depend on them. */
final class Dependencies
{
    /** @var array<string, array<int, TestInterface>> by signature */
    private array $others = [];

    /** @var array<string, bool> */
    private array $loaded = [];

    /** @var array<string, true> signatures of tests that may not run */
    public private(set) array $excluded = [];

    /**
     * @param TestInterface[] $unselected that were loaded, but not selected
     * @param \Closure(string): TestInterface[] $load reads more tests, given the signature of one of them
     * @param \Closure(TestInterface): bool $mayRun
     */
    public function __construct(private readonly array $unselected, private readonly \Closure $load, private readonly \Closure $mayRun)
    {
    }

    /**
     * @param TestInterface[] $tests
     * @return TestInterface[] tests to add, including the ones these depend on
     */
    public function missingFor(array $tests): array
    {
        $this->remember($this->unselected);
        $seen = $added = [];
        foreach ($tests as $test) {
            $seen[Descriptor::getTestSignature($test)] = true;
        }
        // an iterator also gets the tests that are added
        $queue = new \ArrayIterator($tests);
        foreach ($queue as $test) {
            foreach ($this->dependenciesOf($test) as $name) {
                if (isset($seen[$name])) {
                    continue;
                }
                $seen[$name] = true;
                isset($this->others[$name]) || $this->loadNamed($name);
                $found = array_filter($this->others[$name] ?? [], $this->mayRun);
                if (!$found && isset($this->others[$name])) {
                    $this->excluded[$name] = true;
                }
                foreach ($found as $needed) {
                    $added[] = $queue[] = $needed;
                }
            }
        }
        return $added;
    }

    /** @return string[] */
    private function dependenciesOf(TestInterface $test): array
    {
        $names = TestOrder::dependenciesOf($test);
        // the tests of a class are only known once it is loaded
        $classes = array_filter($names, static fn(string $name) => str_ends_with($name, ':class'));
        array_map($this->loadNamed(...), $classes);
        return $classes ? TestOrder::dependenciesOf($test) : $names;
    }

    /** @param TestInterface[] $tests */
    private function remember(array $tests): void
    {
        foreach ($tests as $test) {
            $this->others[Descriptor::getTestSignature($test)][] = $test;
        }
    }

    private function loadNamed(string $name): void
    {
        $class = strstr($name, ':', true) ?: $name;
        if (!isset($this->loaded[$class])) {
            $this->loaded[$class] = true;
            $new = ($this->load)($name);
            $this->remember(array_filter($new, fn(TestInterface $test) => !isset($this->others[Descriptor::getTestSignature($test)])));
        }
    }
}
