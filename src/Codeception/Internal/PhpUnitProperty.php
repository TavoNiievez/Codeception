<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Exception\InvalidTestException;
use Codeception\Lib\Notification;
use PHPUnit\Event\Event;
use PHPUnit\Event\Facade;
use PHPUnit\Event\Test;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\PropertyBased\InvalidPropertyException;
use PHPUnit\Framework\PropertyTestSuite;
use PHPUnit\Framework\TestCase;
use PHPUnit\TextUI\Configuration\Registry;

/** Checks properties of PHPUnit 14: tests that are run with many generated examples instead of once. */
final class PhpUnitProperty
{
    private const string ATTRIBUTE = 'PHPUnit\Framework\Attributes\Property';

    /** @var \ArrayObject<int, Event>|null */
    private static ?\ArrayObject $events = null;

    private ?TestCase $last = null;

    private ?TestCase $falsifying = null;

    private int $assertions = 0;

    /** @param \Closure(): TestCase $create */
    private function __construct(private readonly \Closure $create)
    {
    }

    public static function isOne(\ReflectionMethod $method): bool
    {
        return $method->getAttributes(self::ATTRIBUTE) !== [] && PhpUnit::isAtLeast(14);
    }

    /**
     * @param \Closure(): TestCase $create
     * @param \Closure(TestCase, int): void $finish receives the example to report and the number of assertions of all examples
     */
    public static function check(TestCase $case, string $location, \Closure $create, \Closure $finish): void
    {
        $property = new self($create);
        $failure = $property->run($case, $location);
        $finish($property->falsifying ?? $property->last ?? $case, $property->assertions);
        $failure && throw $failure;
    }

    private function run(TestCase $case, string $location): ?\Throwable
    {
        $recorded = self::$events ??= self::watch();
        $recorded->exchangeArray([]);
        try {
            PropertyTestSuite::fromTestCase($case::class . '::' . $case->name(), Facade::emitter(), $case, null, self::numberOfExamples($case), $this->example(...))->run();
        } finally {
            $events = $recorded->exchangeArray([]);
        }
        $this->remember();
        $failure = null;
        foreach ($events as $event) {
            match (true) {
                $event instanceof Test\Finished => $this->assertions = $event->numberOfAssertionsPerformed(),
                $event instanceof Test\ConsideredRisky, $event instanceof Test\PhpunitWarningTriggered => Notification::warning("{$event->message()} in", $location),
                $event instanceof Test\Skipped => $failure ??= PhpUnit::skipped($event->message()),
                $event instanceof Test\MarkedIncomplete => $failure ??= PhpUnit::incomplete($event->throwable()->message()),
                $event instanceof Test\Failed, $event instanceof Test\Errored => $failure ??= $this->failure($event),
                default => null,
            };
        }
        return $failure;
    }

    /** @return positive-int */
    private static function numberOfExamples(TestCase $case): int
    {
        $examples = new \ReflectionMethod($case, $case->name())->getAttributes(self::ATTRIBUTE)[0]->newInstance()->examples();
        return max(1, ($examples ?? 0) > 0 ? $examples : Registry::get()->propertyExamples());
    }

    private function example(): TestCase
    {
        $this->remember();
        return $this->last = ($this->create)();
    }

    /** PHPUnit checks more examples after the one that it reports. */
    private function remember(): void
    {
        if ($this->last?->propertyExample()?->failureIsReported() && $this->last->propertyExample()->throwableThatEndedIt()) {
            $this->falsifying ??= $this->last;
        }
    }

    /** The event tells the counterexample, but only the exception has the differences and the trace. */
    private function failure(Test\Failed|Test\Errored $event): \Throwable
    {
        $description = $event->throwable();
        $message = rtrim($description->message());
        if (str_contains($message, "\n\nProperty falsified after ")) {
            $message .= "\n\nThe option --seed " . Registry::get()->randomSeed() . ' generates the same examples again';
        }
        $thrown = $this->falsifying?->propertyExample()?->throwableThatEndedIt();
        if ($thrown && $thrown::class === $description->className()) {
            new \ReflectionProperty($thrown instanceof \Error ? \Error::class : \Exception::class, 'message')->setValue($thrown, $message);
            return $thrown;
        }
        return match (true) {
            $event instanceof Test\Failed => new AssertionFailedError($message),
            $description->className() === InvalidPropertyException::class => new InvalidTestException($message),
            default => new Exception("{$description->className()}: $message"),
        };
    }

    /** @return \ArrayObject<int, Event> */
    private static function watch(): \ArrayObject
    {
        $events = new \ArrayObject();
        $record = $events->append(...);
        Facade::instance()->registerSubscribers(
            new class ($record) implements Test\FailedSubscriber {
                use RecordsEvents;
            },
            new class ($record) implements Test\ErroredSubscriber {
                use RecordsEvents;
            },
            new class ($record) implements Test\SkippedSubscriber {
                use RecordsEvents;
            },
            new class ($record) implements Test\MarkedIncompleteSubscriber {
                use RecordsEvents;
            },
            new class ($record) implements Test\ConsideredRiskySubscriber {
                use RecordsEvents;
            },
            new class ($record) implements Test\PhpunitWarningTriggeredSubscriber {
                use RecordsEvents;
            },
            new class ($record) implements Test\FinishedSubscriber {
                use RecordsEvents;
            },
        );
        return $events;
    }
}
