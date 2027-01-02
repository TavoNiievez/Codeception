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

final class TestRunner
{
    /** @var array<string, string[]>|null */
    private ?array $cycles = null;

    /** @param TestInterface[] $tests all tests of the suite, among which dependencies may form a circle */
    public function __construct(
        private readonly EventDispatcher $dispatcher,
        private readonly ModuleHooks $hooks,
        private readonly string $suite,
        private readonly ResultAggregator $result,
        private readonly bool $reportUseless = false,
        private readonly array $tests = [],
        private readonly int $attempts = 1,
    ) {
    }

    public function run(TestInterface $test, ?\Throwable $failure = null, ?Coverage $coverage = null, ?SeparateProcess $process = null): Outcome
    {
        $this->dispatcher->hasListeners(Events::TEST_START) && $this->dispatcher->dispatch(new TestEvent($test), Events::TEST_START);
        $metadata = $test->getMetadata();
        $attempts = 1;
        if (!$failure && ($this->attempts > 1 || Attributes::$concernRunner)) {
            $attempts = Repetition::attemptsOf($test, $this->attempts);
            $reason = $metadata->repetition?->reasonToSkip();
            $failure = $reason === null ? null : PhpUnit::skipped($reason);
        }
        // the other process has modules of its own
        $process && $this->dispatcher->removeSubscriber($this->hooks);
        $total = 0.0;
        $retried = [];
        $problem = null;
        for ($attempt = 1; true; $attempt++) {
            $time = 0.0;
            $assertions = 0;
            $isStarted = false;
            $fails = [];
            $thrown = $status = null;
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
                    [$status, $fails, $time, $assertions] = $process->run($test, $coverage);
                } else {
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
                }
            } catch (\Throwable $thrown) {
                // PHPUnit counts a call of `fail()`, which doesn't assert anything
                if (PhpUnit::isFailedAssertion($thrown) && ($thrown->getTrace()[0]['class'] ?? '') === Assert::class && $thrown->getTrace()[0]['function'] === 'fail') {
                    $assertions--;
                }
            }
            if ($status === null) { // otherwise the other process has found it out
                $fails = $metadata->softFailures;
                $thrown && $fails[] = $thrown;
                if ($unintended = $coverage?->stop(!$fails, $time)) {
                    $fails[] = $unintended;
                }
                $status = $this->status($test, $fails, $assertions);
                if ($status === Status::Useless) {
                    $fails[] = new UselessTestException($assertions === 0 ? 'This test did not perform any assertions' : "This test indicates it does not perform assertions but $assertions assertions were performed");
                }
            }
            $fail = $fails ? array_find(array_reverse($fails), static fn(\Throwable $fail) => Status::of($fail) === $status) : null;
            if ($test instanceof Cest && $test->hookFailures) {
                $fails = [...$fails, ...$test->hookFailures];
            }
            $total += $time;
            if ($attempt === $attempts || !$fail || !$status->isDefect() || $fail instanceof Terminated || $this->result->shouldStop() || !$test instanceof Test) {
                break;
            }
            try {
                $this->fire(Events::TEST_RETRY, new FailEvent($test, $fail, $time));
                $isStarted && $this->fire(Events::TEST_AFTER, $test, $time);
            } catch (\Throwable $problem) { // of a listener, which ends the run
                break;
            }
            $retried[] = "attempt $attempt: " . (rtrim((string) strtok($fail->getMessage(), "\n"), '. ') ?: $fail::class);
            $this->hooks->startTest(); // problems of this attempt don't matter any more
            $test->resetForRetry();
        }
        if (!$problem) {
            try {
                $fail
                    ? $this->fire(Status::of($fail)->event(), new FailEvent($test, $fail, $total))
                    : $this->fire(Events::TEST_SUCCESS, $test, $total);
                if ($isStarted) {
                    $this->fire(Events::TEST_AFTER, $test, $total);
                }
                if ($problems = $this->hooks->takeProblems()) {
                    $status = Status::Error;
                    $fails = [...$fails, ...$problems];
                    $this->dispatcher->dispatch(new FailEvent($test, end($problems), $total), Events::TEST_ERROR);
                }
                $this->result->remember(Descriptor::getTestSignature($test), $status === Status::Success);
                $this->dispatcher->hasListeners(Events::TEST_END) && $this->dispatcher->dispatch(new TestEvent($test, $total), Events::TEST_END);
            } catch (\Throwable $problem) { // of a listener: it ends the run, but must not hide what happened to the test
            }
        }
        $process && $this->dispatcher->addSubscriber($this->hooks);
        if ($retried && $status === Status::Success) {
            Notification::warning("Flaky test, passed at attempt $attempt of $attempts (" . implode('; ', $retried) . ')', Descriptor::getTestFullName($test));
        }
        $metadata->repetition && $status->isDefect() && $metadata->repetition->fail();
        return new Outcome($test, $status, $total, max(0, $assertions), $this->suite, $fails, $problem, $attempt);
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
        foreach ($test->getMetadata()->getGroups() as $group) {
            if ($this->dispatcher->hasListeners("$name.$group")) {
                $event = $event instanceof TestEvent ? $event : new TestEvent($test, $time);
                $this->dispatcher->dispatch($event, "$name.$group");
            }
        }
        if ($this->dispatcher->hasListeners($name)) {
            $this->dispatcher->dispatch($event instanceof TestEvent ? $event : new TestEvent($test, $time), $name);
        }
    }

    private function unmetDependency(TestInterface $test): ?\Throwable
    {
        $this->cycles ??= TestOrder::cycles($this->tests);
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
