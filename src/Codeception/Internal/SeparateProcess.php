<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Application;
use Codeception\Configuration;
use Codeception\Event\StepEvent;
use Codeception\Events;
use Codeception\Exception\ConfigurationException;
use Codeception\Exception\TestRuntimeException;
use Codeception\GroupObject;
use Codeception\Internal\Config\Projects;
use Codeception\Lib\Console\Output;
use Codeception\Lib\Notification;
use Codeception\ResultAggregator;
use Codeception\SuiteManager;
use Codeception\Test\DataProvider;
use Codeception\Test\Descriptor;
use Codeception\Test\Interfaces\ScenarioDriven;
use Codeception\Test\Test;
use Codeception\Test\TestCaseWrapper;
use Codeception\TestInterface;
use Codeception\Util\Debug;
use Codeception\Util\FileSystem;
use SebastianBergmann\CodeCoverage\CodeCoverage;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * Runs tests with the attributes `RunInSeparateProcess` and `RunTestsInSeparateProcesses` of PHPUnit.
 * The process loads the configuration, the modules and the file of the test again. It runs all hooks of
 * modules, but no extensions except for group objects. The others get the events of the test in this process.
 */
final class SeparateProcess
{
    /**
     * PHP ignores `auto_prepend_file` for code that is given as an option, so this is written to a file.
     * A phar without this extension in its name has to be loaded before its files are found.
     */
    private const string CODE = '<?php $argv[3] === "" || Phar::loadPhar($argv[3]); require $argv[1]; Codeception\Internal\SeparateProcess::main($argv[2]);';

    /** How long an interrupted test may take to clean up. */
    private const int SECONDS_TO_END = 5;

    /** @var GroupObject[] */
    private array $groupObjects = [];

    public function __construct(private readonly array $settings, private readonly Options $options, private readonly EventDispatcher $dispatcher)
    {
    }

    /** Annotations of these names, whose values are texts, have no effect, as in PHPUnit. */
    public static function isNeededFor(TestInterface $test): bool
    {
        $params = $test->getMetadata()->getParam();
        return in_array(true, [...$params['runinseparateprocess'] ?? [], ...$params['runtestsinseparateprocesses'] ?? []], true);
    }

    /** Modules and group objects, which prepare something with modules, are called in the other process instead. */
    public function pause(ModuleHooks $hooks): void
    {
        array_map($this->dispatcher->removeSubscriber(...), [$hooks, ...$this->groupObjects()]);
    }

    public function resume(ModuleHooks $hooks): void
    {
        array_map($this->dispatcher->addSubscriber(...), [$hooks, ...$this->groupObjects]);
    }

    /** @return GroupObject[] */
    private function groupObjects(): array
    {
        $found = [];
        foreach ($this->dispatcher->getListeners() as $listeners) {
            foreach ($listeners as $listener) {
                if (is_array($listener) && $listener[0] instanceof GroupObject) {
                    $found[spl_object_id($listener[0])] = $listener[0];
                }
            }
        }
        return $this->groupObjects = array_values($found);
    }

    /** @return array{Status, \Throwable[], float, int} status, failures, time and assertions */
    public function run(Test $test, ?Coverage $coverage): array
    {
        $result = $this->execute($this->instructions($test, $coverage));
        Notification::import($result['notifications']);
        if ($result['problem']) {
            throw $result['problem'];
        }
        if ($result['coverage'] !== null) {
            $measured = unserialize($result['coverage']);
            $measured instanceof CodeCoverage && $coverage?->add($measured);
        }
        if ($test instanceof TestCaseWrapper) {
            $test->setOutput($result['output']);
            TestCaseWrapper::importResults(unserialize($result['results']));
        }
        array_map($test->getMetadata()->addSoftFailure(...), array_slice($result['fails'], 0, $result['softFailures']));
        foreach ($result['reports'] as $type => $report) {
            $test->getMetadata()->addReport((string) $type, $report);
        }
        $this->repeatSteps($test, $result['steps']);
        return [Status::from($result['status']), $result['fails'], $result['time'], $result['assertions']];
    }

    /**
     * Listeners get the steps once the test is over.
     *
     * @param \Codeception\Step[] $steps
     */
    private function repeatSteps(Test $test, array $steps): void
    {
        foreach ($steps as $step) {
            self::scenarioOf($test)?->addStep($step);
            $this->dispatcher->dispatch(new StepEvent($test, $step), Events::STEP_BEFORE);
            $step->failure && $this->dispatcher->dispatch(new StepEvent($test, $step), Events::STEP_FAIL);
            $this->dispatcher->dispatch(new StepEvent($test, $step), Events::STEP_AFTER);
        }
    }

    private static function scenarioOf(TestInterface $test): ?\Codeception\Scenario
    {
        return $test instanceof ScenarioDriven || $test instanceof TestCaseWrapper ? $test->getScenario() : null;
    }

    /** @return array<string, mixed> */
    private function instructions(Test $test, ?Coverage $coverage): array
    {
        $metadata = $test->getMetadata();
        $output = $this->options->output;
        $preserve = array_filter($metadata->getParam('preserveglobalstate') ?? [], is_bool(...));
        $instructions = [
            'directory' => Application::$directory,
            'projects' => array_values(array_unique([Projects::$main ?? [Configuration::file(), Configuration::overrides()], [Configuration::file(), Configuration::overrides()]], SORT_REGULAR)),
            'root' => Projects::$root,
            'bootstrap' => $this->options->bootstrap,
            'output' => ['verbosity' => $output?->getVerbosity(), 'colors' => $output?->isDecorated(), 'ansi' => !$output?->ascii],
            'suite' => $this->settings['name'],
            'settings' => $this->settings,
            'extensions' => $this->options->extensions,
            'seed' => $this->options->seed,
            'file' => $metadata->getFilename(),
            'signature' => Descriptor::getTestSignature($test),
            'index' => $metadata->getIndex(),
            'data' => $test instanceof TestCaseWrapper && $metadata->getIndex() !== null ? $test->exportData() : null,
            'name' => Descriptor::getTestFullName($test),
            'dependencies' => TestOrder::dependenciesOf($test),
            'coverage' => $coverage !== null,
            'state' => $preserve && end($preserve) ? GlobalState::capture(Descriptor::getTestFullName($test)) : null,
        ];
        try {
            $instructions['results'] = serialize($test instanceof TestCaseWrapper ? $test->exportResults() : []);
            serialize($instructions);
        } catch (\Throwable $e) {
            $reason = isset($instructions['results']) ? 'the configuration of its suite' : 'what a test it depends on has returned';
            throw new TestRuntimeException("Test can't be run in a separate process, as $reason can't be serialized: {$e->getMessage()}", previous: $e);
        }
        return $instructions;
    }

    /**
     * @param array<string, mixed> $instructions
     * @return array<string, mixed>
     */
    private function execute(array $instructions): array
    {
        // other users must neither read nor write what is unserialized
        $directory = sys_get_temp_dir() . '/codecept-' . bin2hex(random_bytes(8));
        $file = "$directory/test";
        if (!@mkdir($directory, 0o700) || file_put_contents($file, serialize($instructions)) === false || file_put_contents("$directory/run.php", self::CODE) === false) {
            throw new ConfigurationException('Tests can only be run in separate processes if the directory for temporary files is writable: ' . sys_get_temp_dir());
        }
        $process = null;
        try {
            $autoload = $GLOBALS['_composer_autoload_path'] ?? dirname(__DIR__, 3) . '/autoload.php';
            $process = proc_open([PHP_BINARY, ...PhpSettings::options(), "$directory/run.php", $autoload, $file, \Phar::running(false)], [STDIN, STDOUT, STDERR], $pipes);
            $process || throw new TestRuntimeException('Process for the test could not be started');
            // signals are only handled between calls, so this must not block
            while (($status = proc_get_status($process))['running']) {
                usleep(1000);
            }
            $result = is_file("$file.result") ? file_get_contents("$file.result") : false;
            if ($result === false) {
                $end = $status['signaled'] ? "was terminated by signal $status[termsig]" : "ended with exit code $status[exitcode] before the test was finished";
                throw new TestRuntimeException("Test was run in a separate process, which $end");
            }
            return Replica::unpack($result);
        } finally {
            $process && self::end($process);
            FileSystem::deleteDir($directory);
        }
    }

    /** @param resource $process */
    private static function end($process): void
    {
        $end = hrtime(true) + self::SECONDS_TO_END * 1_000_000_000;
        for ($isAsked = false; ($status = proc_get_status($process))['running']; $isAsked = true) {
            $isAsked || proc_terminate($process);
            hrtime(true) < $end || proc_terminate($process, 9);
            usleep(1000);
        }
        proc_close($process);
    }

    /** Runs in the other process. */
    public static function main(string $file): void
    {
        defined('PHPUNIT_CHILD_PROCESS') || define('PHPUNIT_CHILD_PROCESS', true);
        $instructions = unserialize((string) file_get_contents($file));
        unlink($file); // contains the configuration, which must not stay if both processes are killed
        $isDone = false;
        $finish = static function (array $result) use ($file, &$isDone): void {
            $isDone = true;
            $result += ['problem' => null, 'notifications' => Notification::take()];
            // the other process must not see a part of it
            file_put_contents("$file.part", Replica::pack($result)) !== false && rename("$file.part", "$file.result");
        };
        register_shutdown_function(static function () use ($finish, &$isDone): void {
            $error = error_get_last();
            if (!$isDone && $error && $error['type'] & (E_ERROR | E_CORE_ERROR | E_COMPILE_ERROR | E_PARSE)) {
                $finish(['problem' => new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line'])]);
            }
        });
        try {
            $finish(self::runTest($instructions));
        } catch (\Throwable $problem) {
            $finish(['problem' => $problem]);
        }
    }

    /**
     * @param array<string, mixed> $instructions
     * @return array<string, mixed>
     */
    private static function runTest(array $instructions): array
    {
        $output = new Output($instructions['output']);
        $output->isDebugging() && Debug::setOutput($output);
        Application::$directory = $instructions['directory'];
        Application::loadConsole();
        foreach ($instructions['projects'] as [$file, $overrides]) {
            Configuration::config($file, $overrides);
        }
        Projects::$root = $instructions['root'];
        PhpUnit::prepare();
        $instructions['bootstrap'] && require_once realpath($instructions['bootstrap']);
        Runner::limitMemory(Configuration::config()['settings']['memory_limit']);
        $instructions['state'] === null || GlobalState::restore($instructions['state']);

        $dispatcher = new EventDispatcher();
        $options = new Options(seed: $instructions['seed'], noRebuild: true, completesTests: false, isSeparateProcess: true);
        self::loadGroupObjects($instructions, $options->toArray(array_merge(Configuration::config()['settings'], $instructions['output'])), $dispatcher);
        $manager = new SuiteManager($dispatcher, $instructions['suite'], $instructions['settings'], $options);
        $manager->initialize();
        if ($instructions['index'] === null || $instructions['data'] !== null) {
            DataProvider::$given = $instructions['index'] === null ? [] : [$instructions['signature'] => [$instructions['index'] => unserialize($instructions['data'])]];
        }
        $manager->loadTests($instructions['file']);
        $manager->getSuite()->setTests([self::find($manager->getSuite()->getTests(), $instructions)]);
        TestCaseWrapper::importResults(unserialize($instructions['results']));
        $result = new ResultAggregator();
        Terminated::throwOnSignals($result->stop(...)); // so that modules clean up
        array_map(static fn(string $name) => $result->remember($name, true), $instructions['dependencies']);
        $coverage = $instructions['coverage'] ? Coverage::create(['coverage' => null], $output) : null;
        $coverage?->startSuite($instructions['settings'], $manager->getModuleContainer()->all());
        Notification::take(); // the other process has loaded the tests as well
        $report = null;
        try {
            $manager->run($result, static function (Outcome $outcome) use (&$report): void {
                $report = self::describe($outcome);
            }, $coverage);
        } catch (\Throwable $problem) {
            $report ?? throw $problem;
            $report['fails'][] = $problem;
            $report['status'] = Status::Error->value;
        }
        $measured = $coverage?->take();
        return ($report ?? throw new TestRuntimeException('Test was not run in the separate process')) + ['coverage' => $measured ? serialize($measured) : null];
    }

    /**
     * @param TestInterface[] $tests
     * @param array<string, mixed> $instructions
     */
    private static function find(array $tests, array $instructions): TestInterface
    {
        return array_find($tests, static fn(TestInterface $test) => Descriptor::getTestSignature($test) === $instructions['signature'] && $test->getMetadata()->getIndex() === $instructions['index'])
            ?? throw new TestRuntimeException("Test was not found in a separate process: $instructions[name]");
    }

    /** @param array<string, mixed> $instructions */
    private static function loadGroupObjects(array $instructions, array $options, EventDispatcher $dispatcher): void
    {
        $config = Configuration::config()['extensions'];
        $settings = $instructions['settings']['extensions'];
        $entries = [...$config['enabled'], ...$instructions['extensions'], ...$settings['enabled']];
        $isGroupObject = static fn(array|string $entry) => is_subclass_of(is_array($entry) ? (string) key($entry) : $entry, GroupObject::class);
        Extensions::load(['enabled' => array_values(array_filter($entries, $isGroupObject)), 'config' => array_merge($config['config'], $settings['config'])], $dispatcher, $options);
    }

    /** @return array<string, mixed> */
    private static function describe(Outcome $outcome): array
    {
        $test = $outcome->test;
        $scenario = self::scenarioOf($test);
        $scenario && Memory::releaseSteps($scenario);
        $results = $test instanceof TestCaseWrapper ? array_intersect_key($test->exportResults(), [Descriptor::getTestSignature($test) => 1]) : [];
        $fails = $outcome->fails;
        $status = $outcome->status;
        try {
            $results = serialize($results);
        } catch (\Throwable $e) {
            $results = serialize([]);
            if ($status === Status::Success) {
                $fails[] = new TestRuntimeException("What the test has returned can't leave its separate process: {$e->getMessage()}", previous: $e);
                $status = Status::Error;
            }
        }
        return [
            'status' => $status->value,
            'fails' => $fails,
            'softFailures' => count($test->getMetadata()->softFailures),
            'time' => $outcome->time,
            'assertions' => $outcome->assertions,
            'steps' => $scenario?->getSteps() ?? [],
            'reports' => $test->getMetadata()->getReports(),
            'output' => $test instanceof TestCaseWrapper ? $test->getOutput() : '',
            'results' => $results,
        ];
    }
}
