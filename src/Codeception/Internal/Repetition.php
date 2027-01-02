<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Lib\Notification;
use Codeception\Test\Descriptor;
use Codeception\TestInterface;

/** One of several runs of a test with the attribute `Repeat`. */
final readonly class Repetition
{
    /** @param \ArrayObject<int, int> $failed numbers of the repetitions that have failed, shared by all of them */
    private function __construct(public int $number, public int $times, private int $threshold, private \ArrayObject $failed)
    {
    }

    /**
     * @param TestInterface[] $tests
     * @return TestInterface[]
     */
    public static function expand(array $tests): array
    {
        $expanded = [];
        foreach ($tests as $test) {
            [$times, $threshold] = self::valueOf($test, 'repeat') ?? [1, 1];
            if ($times < 2 || $test->getMetadata()->repetition) {
                $expanded[] = $test;
                continue;
            }
            self::valueOf($test, 'retry') && Notification::warning('Tests with both #[Repeat] and #[Retry] are only repeated:', Descriptor::getTestFullName($test));
            $failed = new \ArrayObject();
            for ($number = 1; $number <= $times; $number++) {
                $expanded[] = $copy = $number === $times ? $test : clone $test;
                $copy->getMetadata()->repetition = new self($number, $times, max(1, $threshold), $failed);
            }
        }
        return $expanded;
    }

    public static function timesOf(TestInterface $test): int
    {
        return max(1, (int) (self::valueOf($test, 'repeat')[0] ?? 1));
    }

    public static function attemptsOf(TestInterface $test, int $default): int
    {
        return $test->getMetadata()->repetition ? 1 : max(1, (int) (self::valueOf($test, 'retry')[0] ?? $default));
    }

    /** Annotations of the same name, whose values are texts, belong to other tools. */
    private static function valueOf(TestInterface $test, string $attribute): ?array
    {
        $values = $test->getMetadata()->getParam($attribute);
        if (!$values) {
            return null;
        }
        $values = array_filter($values, is_array(...));
        return end($values) ?: null;
    }

    public function fail(): void
    {
        $this->failed[] = $this->number;
    }

    public function reasonToSkip(): ?string
    {
        $failed = $this->failed->getArrayCopy();
        return count($failed) < $this->threshold ? null : 'Remaining repetition skipped after failure in repetition ' . end($failed);
    }
}
