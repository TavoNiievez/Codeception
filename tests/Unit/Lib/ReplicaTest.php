<?php

declare(strict_types=1);

namespace Tests\Unit\Lib;

use Codeception\Internal\Replica;
use Codeception\Step;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use SebastianBergmann\Comparator\ComparisonFailure;
use Tests\Support\UnitTestCase;

final class ReplicaTest extends UnitTestCase
{
    #[DataProvider('values')]
    public function testCopiesValues(mixed $value): void
    {
        self::assertEquals($value, Replica::unpack(Replica::pack($value)));
    }

    public static function values(): iterable
    {
        yield 'scalars' => [[1, 1.5, 'a', "\xff", null, true, ['x' => ['y' => []]]]];
        yield 'objects' => [[new \ArrayObject([1]), new \DateTimeImmutable('2027-01-01'), \RoundingMode::HalfEven]];
    }

    public function testKeepsExceptionsWithoutWhatCannotBeSerialized(): void
    {
        $previous = new \TypeError('the cause');
        $exception = new class ('broken', static fn() => 1, $previous) extends \DomainException {
            public function __construct(string $message, public readonly ?\Closure $closure, \Throwable $previous)
            {
                parent::__construct($message, 42, $previous);
            }
        };
        $copy = Replica::unpack(Replica::pack($exception));
        self::assertInstanceOf(\DomainException::class, $copy);
        self::assertSame(['broken', 42, $exception->getFile(), $exception->getLine()], [$copy->getMessage(), $copy->getCode(), $copy->getFile(), $copy->getLine()]);
        self::assertSame(['the cause', \TypeError::class], [$copy->getPrevious()->getMessage(), $copy->getPrevious()::class]);
        self::assertSame(array_map(static fn(array $frame) => array_diff_key($frame, ['args' => 1]), $exception->getTrace()), $copy->getTrace());
    }

    public function testKeepsTheDifferenceOfObjectsThatCannotBeSerialized(): void
    {
        $failure = new ExpectationFailedException('differs', new ComparisonFailure(static fn() => 1, static fn() => 2, 'one', 'two'));
        $copy = Replica::unpack(Replica::pack($failure))->getComparisonFailure();
        self::assertSame(['one', 'two', $failure->getComparisonFailure()->getDiff()], [$copy->getExpectedAsString(), $copy->getActualAsString(), $copy->getDiff()]);
    }

    public function testKeepsObjectsTheSame(): void
    {
        $meta = new Step\Meta('logIn', ['davert']);
        $failure = new \RuntimeException('no');
        $steps = [new Step\Action('click', ['a']), new Step\Assertion('see', ['b'])];
        array_map(static fn(Step $step) => $step->setMetaStep($meta), $steps);
        $steps[1]->setFailure($failure);
        [$copies, $fail] = Replica::unpack(Replica::pack([$steps, $failure]));
        self::assertSame($copies[0]->getMetaStep(), $copies[1]->getMetaStep());
        self::assertSame($fail, $copies[1]->failure);
        self::assertSame(array_map(strval(...), $steps), array_map(strval(...), $copies));
    }

    public function testDoesNotCreateObjectsItWasNotGiven(): void
    {
        $value = 'O:11:"ArrayObject":0:{}';
        self::assertSame($value, Replica::unpack(Replica::pack($value)));
    }
}
