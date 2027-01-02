<?php

declare(strict_types=1);

namespace Tests\Cli;

use Codeception\Attribute\Examples;
use Codeception\Example;
use Tests\Support\CliTester;

final class RetryCest
{
    private const string COUNT = 'function tally($name) { file_put_contents($name, "x", FILE_APPEND); return strlen(file_get_contents($name)); }';

    private function writeCest(CliTester $I, string $methods): void
    {
        $I->writeProjectFile('tests/Unit/ACest.php', '<?php use Codeception\Attribute as C; use PHPUnit\Framework\Attributes as P; class ACest { private ' . self::COUNT . " $methods }");
    }

    public function attemptsFailedTestsAgain(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::COUNT . '
            function testPasses() { $this->assertSame(1, $this->tally("passes")); }
            function testFlaky() { $this->assertSame(3, $this->tally("flaky"), "not yet."); }
            #[C\Examples(1), C\Examples(2)] function testData($n) { $this->assertSame([2, $n], [$this->tally("data$n"), $n]); }
            function testError() { $this->tally("error"); throw new Exception("broken"); }
            function testSkipped() { $this->tally("skipped"); $this->markTestSkipped(); }');
        $I->runCodecept('run', '--retry', '3', '--xml', '--html');
        $I->seeFailure();
        $I->seeInOutput('Tests: 6, Assertions: 4, Errors: 1, Skipped: 1.');
        foreach (['passes' => 1, 'flaky' => 3, 'data1' => 2, 'data2' => 2, 'error' => 3, 'skipped' => 1] as $file => $times) {
            $I->assertSame($times, strlen($I->grabProjectFile($file)), $file);
        }
        $I->assertMatchesRegularExpression('~✔ ATest: Flaky \(\d\.\d\ds, attempt 3\)~', $I->grabOutput());
        $I->seeInOutput('WARNING: Flaky test, passed at attempt 3 of 3 (attempt 1: not yet; attempt 2: not yet) tests/Unit/ATest.php:testFlaky');
        $I->seeInOutput('(attempt 1: Failed asserting that two arrays are identical) tests/Unit/ATest.php:testData#1');
        $I->assertStringContainsString('tests="6" assertions="4" errors="1" failures="0" skipped="1"', $I->grabProjectFile('out/report.xml'));
        $I->assertStringNotContainsString('not yet', $I->grabProjectFile('out/report.xml') . $I->grabProjectFile('out/report.html'));
    }

    #[Examples('#[C\Retry(3)]', [], 3)]
    #[Examples('#[P\Retry(3)]', [], 3)]
    #[Examples('#[P\Retry(maxAttempts: 3)]', [], 3)]
    #[Examples('#[C\Retry(3)]', ['--retry', '2'], 3)]
    #[Examples('#[C\Retry(1)]', ['--retry', '2'], 1)]
    #[Examples('', ['--retry', '2'], 2)]
    #[Examples('/** @retry 5 */', [], 1)]
    #[Examples('', [], 1)]
    public function readsTheNumberOfAttempts(CliTester $I, Example $example): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $this->writeCest($I, "$example[0] function fails() { \$this->tally('file'); throw new Exception('broken'); }");
        $I->runCodecept('run', ...$example[1]);
        $I->seeInOutput('Tests: 1, Assertions: 0, Errors: 1.');
        $I->assertSame($example[2], strlen($I->grabProjectFile('file')));
    }

    public function rejectsOtherNumbersOfAttempts(CliTester $I): void
    {
        foreach (['0', 'x', '-1', '1.5'] as $value) {
            $I->runCodecept('run', 'Unit', "--retry=$value");
            $I->seeFailure();
            $I->seeInOutput("Retry must be given as the number of attempts, e.g. 3, got $value");
        }
    }

    public function callsHooksForEachAttempt(CliTester $I): void
    {
        $I->amInAProject("extensions: {enabled: [Watcher]}\nsuites: {Unit: {modules: {enabled: [\\Helper\\Watch]}}}");
        $I->writeProjectFile('tests/_support/Helper/Watch.php', '<?php namespace Helper; class Watch extends \Codeception\Module {
            private function log($t) { file_put_contents("log", "$t ", FILE_APPEND); }
            function _before(\Codeception\TestInterface $test) { $this->log("before"); }
            function _failed(\Codeception\TestInterface $test, $fail) { $this->log("failed"); $test->getMetadata()->addReport("page", "of a failure"); }
            function _after(\Codeception\TestInterface $test) { $this->log("after"); if (!is_file("once")) { touch("once"); throw new \Exception("in after"); } } }');
        $I->writeProjectFile('watcher.php', '<?php class Watcher extends Codeception\Extension { static array $events = ["test.start" => "on", "test.before" => "on", "test.fail" => "on", "test.retry" => "on", "test.retry.g" => "on", "test.success" => "on", "test.after" => "on", "test.end" => "on"];
            function on($event, $name) { file_put_contents("events", "$name ", FILE_APPEND); if ($name === "test.end") { file_put_contents("reports", count($event->getTest()->getMetadata()->getReports())); } } }');
        $I->willAutoload('Watcher', 'watcher.php');
        $this->writeCest($I, '#[C\Group("g")] function flaky(Codeception\Scenario $s) { PHPUnit\Framework\Assert::assertSame(2, $this->tally("c")); }');
        $I->runCodecept('run', '--retry', '2');
        $I->seeInOutput('OK (1 test, 1 assertion)');
        $I->assertSame('before failed after before after ', $I->grabProjectFile('log'));
        $I->assertSame('test.start test.before test.retry.g test.retry test.after test.before test.success test.after test.end ', $I->grabProjectFile('events'));
        $I->assertSame('0', $I->grabProjectFile('reports'));
    }

    public function showsStepsOfEachAttempt(CliTester $I): void
    {
        $I->writeProjectFile('tests/Unit/FlakyCest.php', '<?php class FlakyCest { private int $n = 0; function steps(Support\UnitTester $I) { $I->assertSame(2, ++$this->n); } }');
        $I->runCodecept('run', 'Unit', 'FlakyCest', '--retry', '2', '--steps');
        $I->seeInOutput(" I assert same 2,1\n FAILURE, attempted again: Failed asserting that 1 is identical to 2.\n I assert same 2,2\n PASSED at attempt 2\n");
    }

    public function stopsAttemptsWithTheRun(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', 'function testA() { file_put_contents("started", "x", FILE_APPEND); sleep(10); } function testB() { touch("late"); }');
        $I->interruptCodecept(15, 'started', 'run', '--retry', '3');
        $I->seeFailure();
        $I->assertSame('x', $I->grabProjectFile('started'));
        $I->dontSeeProjectFile('late');
    }

    public function givesResultsOfTheLastAttemptToDependentTests(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::COUNT . ' function testA() { $n = $this->tally("a"); $this->assertSame(2, $n); return $n; } #[C\Depends("testA")] function testB($n) { $this->assertSame(2, $n); $this->assertSame(2, $this->tally("b")); }');
        $I->runCodecept('run', '--retry', '2', '--fail-fast');
        $I->seeInOutput('OK (2 tests, 3 assertions)');
    }

    public function repeatsTests(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::COUNT . '
            static $ups = 0; static function setUpBeforeClass(): void { self::$ups++; }
            #[PHPUnit\Framework\Attributes\Repeat(3)] function testSteady(): void { $this->assertSame(1, self::$ups); }
            #[PHPUnit\Framework\Attributes\Repeat(4)] function testOnce(): void { $this->assertNotSame(2, $this->tally("once")); }
            #[PHPUnit\Framework\Attributes\Repeat(failureThreshold: 2, times: 4)] function testTwice(): void { $this->assertGreaterThan(2, $this->tally("twice")); }
            #[PHPUnit\Framework\Attributes\Repeat(2), C\Examples("x"), C\Examples("y")] function testData($x): void { $this->assertIsString($x); }');
        $I->runCodecept('run', '-v', '--retry', '5');
        $I->seeInOutput('Unit Tests (15)');
        $I->seeInOutput('Tests: 15, Assertions: 11, Failures: 3, Skipped: 4.');
        foreach (['Steady | repetition 3 of 3', 'Data | #0 | repetition 2 of 2', 'Data | #1 | repetition 1 of 2', 'Remaining repetition skipped after failure in repetition 2'] as $text) {
            $I->seeInOutput($text);
        }
        $I->assertSame(['xx', 'xx'], [$I->grabProjectFile('once'), $I->grabProjectFile('twice')]);
    }

    public function prefersToRepeat(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $this->writeCest($I, '#[P\Repeat(2), P\Retry(3)] function both() { if ($this->tally("file") === 1) { throw new Exception("broken"); } } #[C\Depends("both")] function after() {}');
        $I->runCodecept('run');
        $I->seeInOutput('Tests with both #[Repeat] and #[Retry] are only repeated: tests/Unit/ACest.php:both');
        $I->seeInOutput('Tests: 3, Assertions: 0, Errors: 1, Skipped: 2.');
    }
}
