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

    /**
     * @param TestInterface[] $tests all tests of the suite, among which dependencies may form a circle
     * @param int|null $attempts of tests without the attribute `Retry`, null if nothing is attempted again
     * @param array<string, object> $services that each attempt gets anew
     * @param array<string, true> $excluded tests that were left out on purpose, by signature
     */
    public function __construct(
        private readonly EventDispatcher $dispatcher,
        private readonly ModuleHooks $hooks,
        private readonly string $suite,
        private readonly ResultAggregator $result,
        private readonly bool $reportUseless = false,
        private readonly array $tests = [],
        private readonly ?int $attempts = 1,
        private readonly array $services = [],
        private readonly array $excluded = [],
    ) {
    }

    public function run(TestInterface $test, ?\Throwable $failure = null, ?Coverage $coverage = null, ?SeparateProcess $process = null): Outcome
    {
        $this->dispatcher->hasListeners(Events::TEST_START) && $this->dispatcher->dispatch(new TestEvent($test), Events::TEST_START);
        $attempts = 1;
        if (!$failure && ($this->attempts > 1 || Attributes::$concernRunner)) {
            $attempts = $this->attempts !== null && $test instanceof Test ? Repetition::attemptsOf($test, $this->attempts) : 1;
            $reason = $test->getMetadata()->repetition?->reasonToSkip();
            $failure = $reason === null ? null : PhpUnit::skipped($reason);
        }
        $process?->pause($this->hooks);
        $outcome = $attempts > 1
            ? $this->runUntilItPasses($test, $attempts, $coverage, $process)
            : $this->attempt($test, $failure, $coverage, $process);
        $process?->resume($this->hooks);
        if (!$outcome->problemOfListener) {
            $this->result->remember(Descriptor::getTestSignature($test), $outcome->status === Status::Success);
            try {
                $this->dispatcher->hasListeners(Events::TEST_END) && $this->dispatcher->dispatch(new TestEvent($test, $outcome->time), Events::TEST_END);
            } catch (\Throwable $problem) {
                $outcome = $outcome->withProblemOfListener($problem);
            }
        }
        Attributes::$concernRunner && $outcome->status->isDefect() && $test->getMetadata()->repetition?->fail();
        return $outcome;
    }

    private function runUntilItPasses(Test $test, int $attempts, ?Coverage $coverage, ?SeparateProcess $process): Outcome
    {
        $state = $test->keepForRetry();
        $time = 0.0;
        $retried = [];
        for ($number = 1; true; $number++) {
            $outcome = $this->attempt($test, null, $coverage, $process, mayBeRetried: $number < $attempts);
            $time += $outcome->time;
            if (!$outcome->isRetried) {
                break;
            }
            $retried[] = $outcome->getFail() ?? throw new \LogicException('Only failures are attempted again');
            $this->hooks->startTest(); // problems of this attempt don't matter any more
            $test->resetForRetry();
            $state?->restore();
            $this->services && $test->getMetadata()->shareServices($this->services);
        }
        if ($retried && $outcome->status === Status::Success) {
            $reasons = array_map(static fn(int $i, \Throwable $fail) => 'attempt ' . ($i + 1) . ': ' . (rtrim((string) strtok($fail->getMessage(), "\n"), '. ') ?: $fail::class), array_keys($retried), $retried);
            Notification::warning("Flaky test, passed at attempt $number of $attempts (" . implode('; ', $reasons) . ')', Descriptor::getTestFullName($test));
        }
        return $retried ? $outcome->after($retried, $time) : $outcome;
    }

    private function attempt(TestInterface $test, ?\Throwable $failure, ?Coverage $coverage, ?SeparateProcess $process, bool $mayBeRetried = false): Outcome
    {
        $metadata = $test->getMetadata();
        $time = 0.0;
        $assertions = 0;
        $isStarted = $isRetried = false;
        $fails = [];
        $thrown = $status = $problem = null;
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
            $status = $fails || $this->reportUseless ? $this->status($test, $fails, $assertions) : Status::Success;
            if ($status === Status::Useless) {
                $fails[] = new UselessTestException($assertions === 0 ? 'This test did not perform any assertions' : "This test indicates it does not perform assertions but $assertions assertions were performed");
            }
        }
        $fail = $fails ? array_find(array_reverse($fails), static fn(\Throwable $fail) => Status::of($fail) === $status) : null;
        if ($test instanceof Cest && $test->hookFailures) {
            $fails = [...$fails, ...$test->hookFailures];
        }
        $mayBeRetried = $mayBeRetried && $isStarted && !$thrown instanceof Terminated;
        try {
            if ($fail) {
                $isRetried = $mayBeRetried && $status->isDefect() && !$this->result->shouldStop();
                $this->fire($isRetried ? Events::TEST_RETRY : Status::of($fail)->event(), new FailEvent($test, $fail, $time));
            } elseif (!$mayBeRetried) {
                $this->fire(Events::TEST_SUCCESS, $test, $time);
            }
            if ($isStarted) {
                $this->fire(Events::TEST_AFTER, $test, $time);
            }
            if (!$isRetried && $problems = $this->hooks->takeProblems()) {
                $status = Status::Error;
                $fails = [...$fails, ...$problems];
                $isRetried = $mayBeRetried && !$this->result->shouldStop();
                $this->dispatcher->dispatch(new FailEvent($test, end($problems), $time), $isRetried ? Events::TEST_RETRY : Events::TEST_ERROR);
            } elseif (!$fail && $mayBeRetried) { // before, the modules could still have failed
                $this->fire(Events::TEST_SUCCESS, $test, $time);
            }
        } catch (\Throwable $problem) { // of a listener: it ends the run, but must not hide what happened to the test
        }
        return new Outcome($test, $status, $time, max(0, $assertions), $this->suite, $fails, $problem, $isRetried && !$problem);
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
        if ($this->result->knows($name)) {
            return PhpUnit::skipped("This test depends on $name to pass");
        }
        if (isset($this->excluded[$name])) {
            Notification::warning("Skipped, as it depends on $name, which was excluded:", Descriptor::getTestFullName($test));
            return PhpUnit::skipped("This test depends on $name to pass");
        }
        [$class, $method] = explode(':', str_contains($name, ':') ? $name : TestOrder::className($test) . ":$name");
        return new InvalidTestException("This test depends on $name, which " . ($test instanceof TestCaseWrapper && $method !== 'class' && class_exists($class) && !method_exists($class, $method)
            ? 'does not exist'
            : 'was not run. Tests can only depend on those of the same suite, or of earlier ones that are run as well'));
    }
}
