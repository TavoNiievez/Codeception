<?php

declare(strict_types=1);

namespace Tests\Cli;

use Codeception\Attribute\Examples;
use Codeception\Example;
use Tests\Support\CliTester;
use Tests\Support\Helper\Codecept;

final class SeparateProcessCest
{
    private const string SEPARATE = '#[PHPUnit\Framework\Attributes\RunInSeparateProcess]';

    public function isolatesTests(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', 'static $changed = false;
            function testLeaks() { self::$changed = true; define("LEAK", 1); $GLOBALS["leak"] = 1; ini_set("precision", "5"); $this->assertFalse(defined("PHPUNIT_CHILD_PROCESS")); }
            ' . self::SEPARATE . ' function testClean() { $this->assertSame([false, false, false], [self::$changed, defined("LEAK"), isset($GLOBALS["leak"])]); $this->assertNotSame("5", ini_get("precision")); define("OWN", 1); $this->assertTrue(defined("PHPUNIT_CHILD_PROCESS")); }
            function testUnchanged() { $this->assertFalse(defined("OWN")); }');
        $I->runCodecept('run');
        $I->seeInOutput('OK (3 tests, 5 assertions)');
    }

    #[Examples('#[P\RunTestsInSeparateProcesses] class ATest extends TestCase', '')]
    #[Examples('#[P\RunTestsInSeparateProcesses] abstract class Base extends TestCase {} class ATest extends Base', '')]
    #[Examples('class ATest extends TestCase', self::SEPARATE)]
    public function findsTheAttributes(CliTester $I, Example $example): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeProjectFile('tests/Unit/ATest.php', "<?php use PHPUnit\\Framework\\{Attributes as P, TestCase}; $example[0] { $example[1] function testA() { \$this->assertTrue(defined('PHPUNIT_CHILD_PROCESS')); } }");
        $I->runCodecept('run');
        $I->seeInOutput('OK (1 test, 1 assertion)');
    }

    public function ignoresAnnotationsLikePhpunit(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', '/** @runInSeparateProcess */ function testA() { $this->assertFalse(defined("PHPUNIT_CHILD_PROCESS")); }');
        $I->runCodecept('run');
        $I->seeInOutput('OK (1 test, 1 assertion)');
    }

    public function reportsWhatHappens(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeProjectFile('tests/Unit/ATest.php', '<?php
            class Custom extends RuntimeException { function __construct(public readonly Closure $unserializable) { parent::__construct("is custom", 5, new LogicException("the cause")); } }
            #[PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses] class ATest extends PHPUnit\Framework\TestCase {
            function testDiff() { $this->assertSame(["a" => 1, "b" => 2], ["a" => 1, "b" => 3]); }
            function testThrows() {
                throw new Custom(fn() => 1);
            }
            function testExits() { exit(3); }
            function testBreaks() { eval("class Broken implements Countable {}"); }
            function testKills() { function_exists("posix_kill") ? posix_kill(getmypid(), 9) : $this->markTestSkipped(); }
            function testSkips() { $this->markTestSkipped("not today"); }
            function testWarns() { trigger_error("is old", E_USER_DEPRECATED); echo "it prints"; $this->assertTrue(true); }
            function testMock() { $mock = $this->createMock(Countable::class); $mock->expects($this->once())->method("count"); }
            }');
        $I->writeProjectFile('temporary/empty', '');
        $I->haveVariable('TMPDIR', realpath($I->grabProjectFiles('temporary')[0]));
        $I->runCodecept('run', '-v', '--xml');
        $I->seeFailure();
        $texts = [
            "-    'b' => 2,\n+    'b' => 3,", "[Custom] is custom\n#1  tests/Unit/ATest.php:6\n", 'Caused by: [LogicException] the cause', 'ended with exit code 3 before the test was finished',
            'Class Broken contains 1 abstract method', 'not today', 'DEPRECATION: is old', 'expected to be ', 'Skipped: ',
        ];
        array_map($I->seeInOutput(...), $texts);
        extension_loaded('posix') && $I->seeInOutput('was terminated by signal 9');
        $I->dontSeeInOutput('run.php');
        $I->assertStringContainsString('<system-out>it prints</system-out>', $I->grabProjectFile('out/report.xml'));
        $I->assertStringContainsString('type="Custom"', $I->grabProjectFile('out/report.xml'));
        $I->assertSame([], $I->grabProjectFiles('temporary/codecept-*'));
    }

    public function exchangesResultsWithOtherTests(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', 'function testMakes() { $this->assertTrue(true); return new ArrayObject([1]); }
            ' . self::SEPARATE . ' #[C\Depends("testMakes")] function testAdds($list) { $list[] = 2; $this->assertCount(2, $list); return $list; }
            #[C\Depends("testAdds")] function testReads($list) { $this->assertSame([1, 2], $list->getArrayCopy()); return fn() => 1; }
            ' . self::SEPARATE . ' #[C\Depends("testReads")] function testClosure($closure) {}
            ' . self::SEPARATE . ' function testReturnsClosure() { $this->assertTrue(true); return fn() => 1; }
            ' . self::SEPARATE . ' #[C\Depends("testReturnsClosure")] function testNever() {}');
        $I->runCodecept('run');
        $I->seeInOutput('Tests: 6, Assertions: 4, Errors: 2, Skipped: 1.');
        $I->seeInOutput("Test can't be run in a separate process, as what a test it depends on has returned can't be serialized");
        $I->seeInOutput("What the test has returned can't leave its separate process");
    }

    public function findsDataSets(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::SEPARATE . ' #[PHPUnit\Framework\Attributes\DataProvider("data")] function testData($x, $y) { $this->assertSame($x, $y()); } static function data() { return ["named" => [1, fn() => 1], [2, fn() => 3], [3, fn() => 3]]; }');
        $I->runCodecept('run', '--xml');
        $I->seeInOutput('Tests: 3, Assertions: 3, Failures: 1.');
        $I->seeInOutput('ATest.php:testData#0');
        $I->assertStringContainsString('name="testData with data set &quot;named&quot;"', $I->grabProjectFile('out/report.xml'));
    }

    public function preservesGlobalStateOnRequest(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeProjectFile('included.php', '<?php function included() { return 1; } echo "not again";');
        $I->writeProjectFile('tests/Unit/FirstCept.php', '<?php $scenario->comment("runs");');
        $I->writeTest('ATest', 'function testSets() { define("LIST", [1]); $GLOBALS["list"] = new ArrayObject([2]); $GLOBALS["closure"] = fn() => 1; $_GET["x"] = "3"; ini_set("precision", "5"); $this->expectOutputString("not again"); require codecept_root_dir("included.php"); }
            ' . self::SEPARATE . ' #[PHPUnit\Framework\Attributes\PreserveGlobalState(true)] function testKeeps() { $this->assertSame([[1], 2, "3", "5", 1], [constant("LIST"), $GLOBALS["list"][0], $_GET["x"], ini_get("precision"), included()]); }
            ' . self::SEPARATE . ' #[PHPUnit\Framework\Attributes\PreserveGlobalState(false)] function testForgets() { $this->assertFalse(defined("LIST")); }');
        $I->runCodecept('run');
        $I->seeInOutput('OK (4 tests, 3 assertions)');
        $I->seeInOutput("Global variable closure was not preserved: Serialization of 'Closure' is not allowed in tests/Unit/ATest.php:testKeeps");
    }

    public function usesModulesOnlyInTheOtherProcess(CliTester $I): void
    {
        $I->amInAProject("extensions: {enabled: [Watcher]}\nsuites: {Unit: {actor: UnitTester, modules: {enabled: [Asserts, \\Helper\\Watch]}}}");
        $I->writeProjectFile('tests/_support/Helper/Watch.php', '<?php namespace Helper; class Watch extends \Codeception\Module {
            private function log($t) { file_put_contents(defined("PHPUNIT_CHILD_PROCESS") ? "child" : "main", "$t ", FILE_APPEND); }
            function _beforeSuite(array $s = []) { $this->log("suite"); } function _afterSuite() { $this->log("end"); }
            function _before(\Codeception\TestInterface $test) { $this->log("before"); } function _after(\Codeception\TestInterface $test) { $this->log("after"); }
            function _beforeStep(\Codeception\Step $s) { $this->log("step"); }
            function _failed(\Codeception\TestInterface $test, $fail) { $this->log("failed"); $test->getMetadata()->addReport("page", "page.html"); } }');
        $I->writeProjectFile('watcher.php', '<?php class Watcher extends Codeception\Extension { static array $events = ["suite.before" => "on", "test.before" => "on", "step.before" => "on", "step.fail" => "on", "test.fail" => "on", "test.after" => "on"];
            function on($event, $name) { file_put_contents("events", "$name ", FILE_APPEND); } }');
        $I->willAutoload('Watcher', 'watcher.php');
        $I->writeProjectFile('tests/Unit/ACest.php', '<?php class ACest { ' . self::SEPARATE . ' function fails(UnitTester $I) { $I->comment("first"); $I->canSeeSame(1, 2); $I->assertTrue(false, "no"); } }');
        $I->writeProjectFile('tests/_support/UnitTester.php', '<?php class UnitTester extends Codeception\Actor { use _generated\UnitTesterActions; function canSeeSame($a, $b) { $this->canSee($a, $b); } private function canSee($a, $b) { $this->getScenario()->runStep(new Codeception\Step\ConditionalAssertion("assertSame", [$a, $b])); } }');
        $I->runCodecept('run', '--steps');
        $I->seeInOutput('Tests: 1, Assertions: 2, Failures: 2.');
        $I->seeInOutput(" first\n");
        $I->seeInOutput(' I assert true false,"no"');
        $I->seeInOutput('Page: page.html');
        $I->assertSame('suite before step step step failed after end ', $I->grabProjectFile('child'));
        $I->assertSame('suite end ', $I->grabProjectFile('main'));
        $I->assertSame('suite.before test.before step.before step.before step.fail step.before step.fail test.fail test.after ', $I->grabProjectFile('events'));
    }

    public function preparesGroupsInTheOtherProcess(CliTester $I): void
    {
        $I->amInAProject("extensions: {enabled: [{RowsGroup: {rows: 3}}]}\nsuites: {Unit: {modules: {enabled: [\\Helper\\Rows]}}}");
        $I->writeProjectFile('tests/_support/Helper/Rows.php', '<?php namespace Helper; class Rows extends \Codeception\Module { public static $rows = 0; function _after(\Codeception\TestInterface $test) { self::$rows = 0; } }');
        $I->writeProjectFile('group.php', '<?php class RowsGroup extends Codeception\GroupObject { static $group = "rows"; function _before(Codeception\Event\TestEvent $e) { $this->getModule("\Helper\Rows")::$rows = $this->config["rows"]; } }');
        $I->willAutoload('RowsGroup', 'group.php');
        $I->writeTest('ATest', self::SEPARATE . ' #[C\Group("rows")] function testA() { $this->assertSame(3, Helper\Rows::$rows); } function testB() { $this->assertSame(0, Helper\Rows::$rows); } #[C\Group("rows")] function testC() { $this->assertSame(3, Helper\Rows::$rows); }');
        $I->runCodecept('run');
        $I->seeInOutput('OK (3 tests, 3 assertions)');
    }

    public function cleansUpWhenItIsInterrupted(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {modules: {enabled: [\\Helper\\Clean]}}}');
        $I->writeProjectFile('tests/_support/Helper/Clean.php', '<?php namespace Helper; class Clean extends \Codeception\Module { private function log($t) { defined("PHPUNIT_CHILD_PROCESS") && file_put_contents("log", "$t ", FILE_APPEND); } function _after(\Codeception\TestInterface $test) { $this->log("after"); } function _afterSuite() { $this->log("end"); } }');
        $I->writeTest('ATest', self::SEPARATE . ' function testA() { touch("started"); sleep(10); }');
        $I->interruptCodecept(15, 'started', 'run');
        $I->seeFailure();
        $I->assertSame('after end ', $I->grabProjectFile('log'));
    }

    public function endsProcessesThatIgnoreSignals(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::SEPARATE . ' function testA() { pcntl_signal(SIGTERM, SIG_IGN); touch("started"); for ($end = time() + 20; time() < $end;) { sleep(1); } touch("late"); }');
        $start = hrtime(true);
        $I->interruptCodecept(15, 'started', 'run');
        $I->seeFailure();
        $I->assertLessThan(10, (hrtime(true) - $start) / 1e9);
        $I->dontSeeProjectFile('late');
    }

    public function callsDataProvidersOnce(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::SEPARATE . ' #[PHPUnit\Framework\Attributes\DataProvider("data")] function testData($n) { $this->assertIsInt($n); } static function data() { file_put_contents("calls", "x", FILE_APPEND); return [[1], "b" => [2], [3]]; }
            ' . self::SEPARATE . ' function testPlain() ' . Codecept::PASS);
        $I->runCodecept('run');
        $I->seeInOutput('OK (4 tests, 4 assertions)');
        $I->assertSame('x', $I->grabProjectFile('calls'));
    }

    public function setsClassesUpInTheirProcess(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $class = '{ static function log($t) { file_put_contents("log", $t . (defined("PHPUNIT_CHILD_PROCESS") ? "+ " : " "), FILE_APPEND); } static function setUpBeforeClass(): void { self::log("up"); } static function tearDownAfterClass(): void { self::log("down"); }';
        $I->writeProjectFile('tests/Unit/ATest.php', "<?php #[PHPUnit\\Framework\\Attributes\\RunTestsInSeparateProcesses] class ATest extends PHPUnit\\Framework\\TestCase $class function testA() " . Codecept::PASS . ' }');
        $I->writeProjectFile('tests/Unit/BTest.php', "<?php class BTest extends PHPUnit\\Framework\\TestCase $class " . self::SEPARATE . ' function testA() ' . Codecept::PASS . ' function testB() ' . Codecept::PASS . ' }');
        $I->runCodecept('run');
        $I->seeInOutput('OK (3 tests');
        $I->assertSame('up+ down+ up+ down+ up down ', $I->grabProjectFile('log'));
    }

    public function usesTheSameConfiguration(CliTester $I): void
    {
        $I->amInAProject('include: [part]');
        $I->writeProjectFile('part/codeception.yml', "namespace: Part\nbootstrap: boot.php\nsuites: {Unit: {env: {a: {}, b: {modules: {enabled: [\\Part\\Helper\\Configured: {value: 1}]}}}}}");
        $I->writeProjectFile('part/tests/boot.php', '<?php define("BOOTED", 1);');
        $I->writeProjectFile('more.php', '<?php define("MORE", 1);');
        $I->writeProjectFile('part/tests/_support/Helper/Configured.php', '<?php namespace Part\Helper; class Configured extends \Codeception\Module { protected array $config = ["value" => 0]; }');
        $I->writeProjectFile('part/tests/Unit/ATest.php', '<?php namespace Part; class ATest extends \Codeception\Test\Unit { #[\PHPUnit\Framework\Attributes\RunInSeparateProcess] function testA() { $this->assertTrue(defined("PHPUNIT_CHILD_PROCESS"));
            $this->assertSame([1, 1, 2, "b"], [BOOTED, MORE, $this->getModule("\Part\Helper\Configured")->_getConfig("value"), $this->getMetadata()->getCurrent("env")]); $this->assertSame("7", ini_get("precision")); } }');
        $I->willPrepend('<?php ini_get("precision") === "7" || ini_set("precision", "7");');
        $I->runCodecept('run', 'Part::Unit', '--env', 'b', '--bootstrap', 'more.php', '-o', 'modules: config: \Part\Helper\Configured: value: 2');
        $I->seeInOutput('OK (1 test, 3 assertions)');
    }

    public function endsWithTheRun(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::SEPARATE . ' function testA() { touch("started"); sleep(4); touch("late"); }');
        $start = hrtime(true);
        $I->interruptCodecept(15, 'started', 'run');
        $I->seeFailure();
        $I->seeInOutput('Tests: 1, Assertions: 0, Errors: 1.');
        $I->assertLessThan(3, (hrtime(true) - $start) / 1e9);
        $I->dontSeeProjectFile('late');
    }

    public function repeatsAndAttemptsAgain(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', 'function tally($name) { file_put_contents($name, "x", FILE_APPEND); return strlen(file_get_contents($name)); }
            ' . self::SEPARATE . ' function testFlaky() { $this->assertSame(2, $this->tally("flaky")); }
            ' . self::SEPARATE . ' #[PHPUnit\Framework\Attributes\Repeat(3)] function testRepeated(): void { $this->assertLessThan(4, $this->tally("repeated")); }');
        $I->runCodecept('run', '--retry', '2');
        $I->seeInOutput('OK (4 tests, 4 assertions)');
        $I->assertSame(['xx', 'xxx'], [$I->grabProjectFile('flaky'), $I->grabProjectFile('repeated')]);
    }

    public function attemptsOnlyAsOftenAsTheAttributeAllows(CliTester $I): void
    {
        $I->amInAProject("settings: {retry: 4}\nsuites: {Unit: {}}");
        $I->writeTest('ATest', self::SEPARATE . ' #[C\Retry(3)] function testA() { file_put_contents("file", "x", FILE_APPEND); $this->fail("no"); } ' . self::SEPARATE . ' function testB() { file_put_contents("other", "x", FILE_APPEND); $this->fail("no"); }');
        $I->runCodecept('run');
        $I->seeInOutput('Tests: 2, Assertions: 0, Failures: 2.');
        $I->assertSame(['xxx', 'xxxx'], [$I->grabProjectFile('file'), $I->grabProjectFile('other')]);
    }

    public function reportsFailuresWithEndlessLists(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeProjectFile('tests/Unit/ATest.php', '<?php class Endless extends Exception { public $list; } class ATest extends PHPUnit\Framework\TestCase { ' . self::SEPARATE . ' function testA() { $list = []; $list["self"] = &$list; $list["again"] = &$list; $e = new Endless("is endless"); $e->list = $list; throw $e; } }');
        $I->runCodecept('run');
        $I->seeInOutput('[Endless] is endless');
    }

    public function worksInAPharWithAnyName(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::SEPARATE . ' function testA() { $this->assertStringStartsWith("phar://", (new ReflectionClass(Codeception\Codecept::class))->getFileName()); }');
        $I->writeProjectFile('build.php', '<?php [, $root, $file] = $argv; $phar = new Phar("$file.phar"); $phar->startBuffering();
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
            $phar->buildFromIterator(new CallbackFilterIterator($files, fn($f) => preg_match("~^" . preg_quote($root) . "/(src|ext|vendor|app|autoload)\b.*\.(php|tpl)$~", $f->getPathname()) && !str_contains($f->getPathname(), "/Tests/")), $root);
            $phar->setStub("<?php Phar::mapPhar(); require \"phar://\" . __FILE__ . \"/app.php\"; __HALT_COMPILER();"); $phar->stopBuffering(); rename("$file.phar", $file);');
        $directory = dirname(realpath($I->grabProjectFiles('codeception.yml')[0]));
        $run = static fn(string ...$command) => (string) shell_exec('cd ' . escapeshellarg($directory) . ' && ' . implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, ...$command])) . ' 2>&1');
        $I->assertSame('', $run('-d', 'phar.readonly=0', 'build.php', rtrim(codecept_root_dir(), '/'), "$directory/codecept"));
        $I->assertStringContainsString('OK (1 test, 1 assertion)', $run('codecept', 'run', '--no-redirect', '--no-colors'));
    }

    public function takesDataAlong(CliTester $I): void
    {
        $I->amInAProject('suites: {Unit: {}}');
        $I->writeTest('ATest', self::SEPARATE . ' #[PHPUnit\Framework\Attributes\DataProvider("data")] function testA($name, $object) { $this->assertNotSame("p" . getmypid(), $name); } static function data() { return ["p" . getmypid() => ["p" . getmypid(), OBJECT]]; }');
        $test = $I->grabProjectFile('tests/Unit/ATest.php');
        $I->writeProjectFile('tests/Unit/ATest.php', str_replace('OBJECT', 'new ArrayObject()', $test));
        $I->runCodecept('run');
        $I->seeInOutput('OK (1 test, 1 assertion)');
        $I->writeProjectFile('tests/Unit/ATest.php', str_replace('OBJECT', 'fn() => 1', $test));
        $I->runCodecept('run');
        $I->seeFailure();
        $I->seeInOutput('Test was not found in a separate process: tests/Unit/ATest.php:testA@p');
    }
}
