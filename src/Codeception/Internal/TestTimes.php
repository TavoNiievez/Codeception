<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Exception\ConfigurationException;
use Codeception\Lib\Notification;
use Codeception\Test\Interfaces\Reported;
use Codeception\Test\TestCaseWrapper;
use Codeception\TestInterface;

/** How long tests have taken, according to JUnit reports. */
final readonly class TestTimes
{
    private int $average;

    /**
     * @param array<string, int> $tests microseconds by class, name and example
     * @param array<string, int> $methods microseconds by class and name
     */
    private function __construct(private array $tests, private array $methods)
    {
        $this->average = $tests ? max(1, (int) round(array_sum($tests) / count($tests))) : 1;
    }

    public static function read(string $pattern): self
    {
        $tests = $methods = [];
        $files = Files::matchingInProject($pattern);
        sort($files);
        $files || Notification::warning('Shards are balanced by the number of tests, as no report matches', $pattern);
        foreach ($files as $file) {
            $document = new \DOMDocument();
            if (!@$document->load($file)) {
                throw new ConfigurationException("$file is no JUnit XML report");
            }
            foreach ($document->getElementsByTagName('testcase') as $case) {
                $time = (int) round((float) $case->getAttribute('time') * 1_000_000);
                [$method, $test] = self::keys($case->getAttribute('class'), $case->getAttribute('name'), $case->getAttribute('feature'));
                $tests[$test][] = $time;
                $methods[$method][] = $time;
            }
        }
        $average = static fn(array $times) => (int) round(array_sum($times) / count($times));
        return new self(array_map($average, $tests), array_map($average, $methods));
    }

    /** @return array{string, string} */
    private static function keys(string $class, string $name, string $example): array
    {
        $name = preg_replace('~ \(repetition \d+ of \d+\)$~D', '', $name) ?? $name;
        $example = preg_replace('~ \| repetition \d+ of \d+$~D', '', $example) ?? $example;
        return [$class . "\n" . preg_replace('~ with data set (?:#\d+|".*")$~s', '', $name), "$class\n$name\n$example"];
    }

    public function count(): int
    {
        return count($this->tests);
    }

    /**
     * @param array<int, TestInterface> $tests
     * @return array<int, int> microseconds
     */
    public function estimate(array $tests): array
    {
        // a test that isn't known yet is taken for an average one of all suites
        return array_map(fn(TestInterface $test) => ($this->timeOf($test) ?? $this->average) * Repetition::timesOf($test), $tests);
    }

    private function timeOf(TestInterface $test): ?int
    {
        $metadata = $test->getMetadata();
        if ($test instanceof TestCaseWrapper) { // asked for its fields, it would create the test case
            $index = $metadata->getIndex();
            $fields = ['class' => $test->className(), 'name' => $metadata->getName() . match (true) {
                $index === null => '',
                is_int($index) => " with data set #$index",
                default => " with data set \"$index\"",
            }];
        } else {
            $fields = $test instanceof Reported ? $test->getReportFields() : ['name' => $test->toString()];
        }
        [$method, $key] = self::keys($fields['class'] ?? '', (string) ($fields['name'] ?? ''), $fields['feature'] ?? '');
        return $this->tests[$key] ?? $this->methods[$method] ?? null;
    }
}
