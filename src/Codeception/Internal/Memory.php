<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Scenario;
use Codeception\Step;
use Codeception\Step\Argument\FormattedOutput;
use Codeception\Test\Interfaces\ScenarioDriven;
use Codeception\Test\TestCaseWrapper;
use Codeception\TestInterface;
use PHPUnit\Framework\Constraint\Constraint;

/** A suite keeps its tests until it ends. This frees what those hold that have passed, once they are reported. */
final class Memory
{
    /** Others may print their arguments in their own way. */
    private const array STEPS = [Step\Action::class, Step\Assertion::class, Step\Condition::class, Step\ConditionalAssertion::class, Step\Meta::class, Step\Retry::class, Step\TryTo::class];

    private int $usage;

    public private(set) ?\Throwable $failure = null;

    public function __construct()
    {
        $this->usage = memory_get_usage();
    }

    public function release(TestInterface $test, array $services): void
    {
        // warnings of destructors are printed, as they are at the end of the script
        set_error_handler(null);
        try {
            $test->getMetadata()->setServices($services);
            $scenario = $test instanceof ScenarioDriven || $test instanceof TestCaseWrapper ? $test->getScenario() : null;
            $scenario && self::releaseSteps($scenario);
            $test instanceof TestCaseWrapper && $test->release();
            if (memory_get_usage() > 2 * $this->usage) {
                gc_collect_cycles();
                $this->usage = memory_get_usage();
            }
        } catch (\Throwable $e) { // of a destructor, which must not stop the other tests
            $this->failure ??= $e;
        } finally {
            restore_error_handler();
        }
    }

    public static function releaseSteps(Scenario $scenario): void
    {
        \Closure::bind(static fn() => $scenario->metaCall = [], null, Scenario::class)();
        foreach ($scenario->getSteps() as $step) {
            $step instanceof Step\Executor && \Closure::bind(static fn() => $step->callable = static fn() => null, null, Step\Executor::class)();
            foreach ([$step, $step->getMetaStep()] as $one) {
                if ($one && in_array($one::class, self::STEPS, true)) {
                    $arguments = $one->getArguments();
                    $printed = array_map(self::printed(...), $arguments);
                    $printed === $arguments || \Closure::bind(static fn() => $one->arguments = $printed, null, Step::class)();
                }
            }
        }
    }

    /** Replaces objects by the names that steps print of them. Those with a text of their own stay, as it is up to the project what happens when they are asked for it. */
    private static function printed(mixed $argument, int $depth = 0): mixed
    {
        if (is_array($argument)) {
            return match (true) {
                $depth > 7 => '...',
                array_any($argument, static fn(mixed $item) => is_array($item) || is_object($item)) => array_map(static fn(mixed $item) => self::printed($item, $depth + 1), $argument),
                default => $argument,
            };
        }
        $hasText = !is_object($argument) || $argument instanceof \Stringable || $argument instanceof FormattedOutput || $argument instanceof Constraint || $argument instanceof \UnitEnum;
        return $hasText ? $argument : \Closure::bind(static fn() => Step::simplify($argument), null, Step::class)();
    }
}
