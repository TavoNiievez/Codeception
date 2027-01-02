<?php

declare(strict_types=1);

namespace Tests\Unit\Lib;

use Codeception\Internal\Shard;
use Codeception\Test\Cept;
use Codeception\TestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UnitTestCase;

final class ShardTest extends UnitTestCase
{
    /** @param array<string, string[]> $dependencies */
    private static function tests(int $count, string $prefix = 'T', array $dependencies = []): array
    {
        return array_map(static function (int $i) use ($prefix, $dependencies): TestInterface {
            $test = new Cept("$prefix$i", "$prefix{$i}Cept.php");
            $test->getMetadata()->setParams(['depends' => $dependencies["$prefix$i"] ?? []]);
            return $test;
        }, $count ? range(1, $count) : []);
    }

    /** @return string[] */
    private static function names(array $tests): array
    {
        return array_map(static fn(TestInterface $test) => $test->getMetadata()->getName(), $tests);
    }

    #[DataProvider('suites')]
    public function testEachTestBelongsToOneShard(int $total, array $suites, array $dependencies = []): void
    {
        $sizes = $all = [];
        foreach (range(1, $total) as $number) {
            $shard = new Shard($number, $total);
            $own = array_merge(...array_map(static fn(int $count, int $i) => $shard->select(self::tests($count, "S{$i}_", $dependencies)), $suites, array_keys($suites)));
            $sizes[] = count($own);
            $all = [...$all, ...self::names($own)];
        }
        sort($all);
        self::assertSame(array_sum($suites), count(array_unique($all)));
        self::assertCount(array_sum($suites), $all);
        self::assertLessThanOrEqual($dependencies ? 3 : 1, max($sizes) - min($sizes));
    }

    public static function suites(): iterable
    {
        yield 'one suite' => [3, [10]];
        yield 'many small suites' => [4, array_fill(0, 9, 1)];
        yield 'suites of all sizes' => [3, [5, 0, 1, 7, 2]];
        yield 'more shards than tests' => [5, [2]];
        yield 'no tests' => [2, [0]];
        yield 'one shard' => [1, [4, 3]];
        yield 'dependencies' => [3, [12], ['S0_1' => ['S0_9Cept'], 'S0_9' => ['S0_4Cept'], 'S0_2' => ['S0_3Cept']]];
    }

    public function testKeepsTheOrderAndDependentTestsTogether(): void
    {
        $tests = self::tests(6, dependencies: ['T5' => ['T2Cept'], 'T6' => ['T5Cept']]);
        self::assertSame(['T2', 'T5', 'T6'], self::names(new Shard(1, 2)->select($tests)));
        self::assertSame(['T1', 'T3', 'T4'], self::names(new Shard(2, 2)->select($tests)));
    }
}
