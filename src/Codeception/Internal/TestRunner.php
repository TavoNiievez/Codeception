<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Event\FailEvent;
use Codeception\Event\TestEvent;
use Codeception\Events;
use Codeception\Exception\InvalidTestException;
use Codeception\Exception\UselessTestException;
use Codeception\Lib\Notification;
use Codeception\ResultAggregator;
use Codeception\Test\Cest;
use Codeception\Test\Descriptor;
use Codeception\Test\Metadata;
use Codeception\Test\Test;
use Codeception\Test\TestCaseWrapper;
use Codeception\TestInterface;
use PHPUnit\Framework\Assert;
use Symfony\Component\EventDispatcher\EventDispatcher;

final readonly class TestRunner
{
    /** @param array<string, string[]> $cycles */
    public function __construct(
        private EventDispatcher $dispatcher,
        private ModuleHooks $hooks,
        private string $suite,
        private ResultAggregator $result,
        private bool $reportUseless = false,
        private array $cycles = [],
        private int $attempts = 1,
    ) {
    }

    public function run(TestInterface $test, ?\Throwable $failure = null, ?Coverage $coverage = null, ?SeparateProcess $process = null): Outcome
    {
        $this->dispatcher->hasListeners(Events::TEST_START) && $this->dispatcher->dispatch(new TestEvent($test), Events::TEST_START);
        $metadata = $test->getMetadata();
        $maxAttempts = $failure ? 1 : Repetition::attemptsOf($test, $this->attempts);
        if (($reason = $metadata->repetition?->reasonToSkip()) !== null) {
            $failure ??= PhpUnit::skipped($reason);
        }
        $this->hooks->isPaused = $process !== null;
        $problem = null;
        $time = 0.0;
        $failed = [];
        try {
            for ($number = 1; true; $number++) {
                $attempt = $this->attempt($test, $failure, $coverage, $process);
                $time += $attempt->time;
                $fail = $attempt->fail;
                if ($number >= $maxAttempts || !$fail || $fail instanceof Terminated || !$attempt->status->isDefect() || !$test instanceof Test || $this->result->shouldStop()) {
                    break;
                }
                if ($problem = $this->prepareRetry($test, $fail, $attempt)) {
                    break;
                }
                $failed[] = "attempt $number: " . (rtrim((string) strtok($fail->getMessage(), "\n"), '. ') ?: $fail::class);
            }
            [$status, $fails] = [$attempt->status, $attempt->fails];
            if (!$problem) {
                [$status, $fails, $problem] = $this->finish($test, $attempt, $time);
            }
        } finally {
            $this->hooks->isPaused = false;
        }
        if ($failed && $status === Status::Success) {
            Notification::warning("Flaky test, passed at attempt $number of $maxAttempts (" . implode('; ', $failed) . ')', Descriptor::getTestFullName($test));
        }
        $status->isDefect() && $metadata->repetition?->fail();
        return new Outcome($test, $status, $time, max(0, $attempt->assertions), $this->suite, $fails, $problem, $number);
    }

    /** Returns the exception of a listener, which ends the run. */
    private function prepareRetry(Test $test, \Throwable $fail, Attempt $attempt): ?\Throwable
    {
        try {
            $this->fire(Events::TEST_RETRY, new FailEvent($test, $fail, $attempt->time));
            $attempt->isStarted && $this->fire(Events::TEST_AFTER, $test, $attempt->time);
        } catch (\Throwable $problem) {
            return $problem;
        }
        $this->hooks->startTest(); // the attempt has failed anyway
        $test->resetForRetry();
        return null;
    }

    private function attempt(TestInterface $test, ?\Throwable $failure, ?Coverage $coverage, ?SeparateProcess $process): Attempt
    {
        $metadata = $test->getMetadata();
        $time = 0.0;
        $assertions = 0;
        $isStarted = false;
        $thrown = null;
        try {
            if ($failure ??= $metadata->getDependencies() ? $this->unmetDependency($test) : null) {
                throw $failure;
            }
            self::failIfBlocked($metadata);
            $isStarted = true;
            $this->fire(Events::TEST_BEFORE, $test);
            self::failIfBlocked($metadata);
            $test instanceof Test || throw new InvalidTestException($test::class . " can't be executed, as it doesn't extend " . Test::class);
            if ($process) {
                $this->hooks->coverage instanceof RemoteCoverage && $this->hooks->coverage->clear();
                return $process->run($test, $coverage);
            }
            PhpUnit::resetAssertions();
            PhpUnit::forgetDeprecations();
            $start = hrtime(true);
            try {
                $coverage?->start($test);
                $test->test();
            } finally {
                $time = (hrtime(true) - $start) / 1e9;
                $assertions = $test->getNumAssertions();
            }
        } catch (\Throwable $thrown) {
            // PHPUnit counts a call of `fail()`, which doesn't assert anything
            if (PhpUnit::isFailedAssertion($thrown) && ($thrown->getTrace()[0]['class'] ?? '') === Assert::class && $thrown->getTrace()[0]['function'] === 'fail') {
                $assertions--;
            }
        }
        $fails = $metadata->softFailures;
        $thrown && $fails[] = $thrown;
        if ($problem = $coverage?->stop(!$fails, $time)) {
            $fails[] = $problem;
        }
        $status = $this->status($test, $fails, $assertions);
        if ($status === Status::Useless) {
            $fails[] = new UselessTestException($assertions === 0 ? 'This test did not perform any assertions' : "This test indicates it does not perform assertions but $assertions assertions were performed");
        }
        $fail = self::decisive($fails, $status);
        return new Attempt($status, [...$fails, ...$test instanceof Cest ? $test->hookFailures : []], $fail, $time, $assertions, $isStarted);
    }

    /** @param \Throwable[] $fails */
    public static function decisive(array $fails, Status $status): ?\Throwable
    {
        return array_find(array_reverse($fails), static fn(\Throwable $fail) => Status::of($fail) === $status);
    }

    /** @return array{Status, \Throwable[], \Throwable|null} */
    private function finish(TestInterface $test, Attempt $attempt, float $time): array
    {
        [$status, $fails, $problem] = [$attempt->status, $attempt->fails, null];
        try {
            $attempt->fail
                ? $this->fire(Status::of($attempt->fail)->event(), new FailEvent($test, $attempt->fail, $time))
                : $this->fire(Events::TEST_SUCCESS, $test, $time);
            if ($attempt->isStarted) {
                $this->fire(Events::TEST_AFTER, $test, $time);
            }
            if ($problems = $this->hooks->takeProblems()) {
                $status = Status::Error;
                $fails = [...$fails, ...$problems];
                $this->dispatcher->dispatch(new FailEvent($test, end($problems), $time), Events::TEST_ERROR);
            }
            $this->result->remember(Descriptor::getTestSignature($test), $status === Status::Success);
            $this->dispatcher->hasListeners(Events::TEST_END) && $this->dispatcher->dispatch(new TestEvent($test, $time), Events::TEST_END);
        } catch (\Throwable $problem) { // of a listener: it ends the run, but must not hide what happened to the test
        }
        return [$status, $fails, $problem];
    }

    private static function failIfBlocked(Metadata $metadata): void
    {
        if ($metadata->isBlocked()) {
            throw $metadata->getSkip() !== null
                ? PhpUnit::skipped($metadata->getSkip())
                : PhpUnit::incomplete((string) $metadata->getIncomplete());
        }
    }

    /** @param \Throwable[] $fails */
    private function status(TestInterface $test, array $fails, int $assertions): Status
    {
        if ($fails) {
            $statuses = array_map(Status::of(...), $fails);
            $worst = array_find([Status::Error, Status::Failure, Status::Incomplete, Status::Skipped], static fn(Status $status) => in_array($status, $statuses, true));
            if ($worst) {
                return $worst;
            }
        }
        if (!$this->reportUseless) {
            return Status::Success;
        }
        $expectsNone = $test instanceof TestCaseWrapper && $test->getTestCase()->doesNotPerformAssertions();
        return ($assertions === 0) !== $expectsNone ? Status::Useless : Status::Success;
    }

    /** Listeners of the groups come first. */
    private function fire(string $name, TestInterface|TestEvent $event, float $time = 0.0): void
    {
        $test = $event instanceof TestEvent ? $event->getTest() : $event;
        $names = [$name];
        if ($groups = $test->getMetadata()->getGroups()) {
            $names = [...array_map(static fn(string $group) => "$name.$group", $groups), $name];
        }
        foreach ($names as $name) {
            if ($this->dispatcher->hasListeners($name)) {
                $event = $event instanceof TestEvent ? $event : new TestEvent($test, $time);
                $this->dispatcher->dispatch($event, $name);
            }
        }
    }

    private function unmetDependency(TestInterface $test): ?\Throwable
    {
        if (($others = $this->cycles[Descriptor::getTestSignature($test)] ?? null) !== null) {
            return new InvalidTestException('This test depends on itself' . ($others ? ', through ' . implode(', ', $others) : ''));
        }
        $name = array_find(TestOrder::dependenciesOf($test), fn(string $name) => !$this->result->hasPassed($name));
        if ($name === null) {
            return null;
        }
        [$class, $method] = explode(':', str_contains($name, ':') ? $name : TestOrder::className($test) . ":$name");
        return $test instanceof TestCaseWrapper && $method !== 'class' && class_exists($class) && !method_exists($class, $method)
            ? new InvalidTestException("This test depends on $name, which does not exist")
            : PhpUnit::skipped("This test depends on $name to pass");
    }
}
