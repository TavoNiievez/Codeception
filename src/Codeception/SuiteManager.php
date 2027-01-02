<?php

declare(strict_types=1);

namespace Codeception;

use Codeception\Event\FailEvent;
use Codeception\Event\SuiteEvent;
use Codeception\Exception\ConfigurationException;
use Codeception\Internal\ActorGenerator;
use Codeception\Internal\Attributes;
use Codeception\Internal\ClassFixtures;
use Codeception\Internal\Coverage;
use Codeception\Internal\Dependencies;
use Codeception\Internal\Memory;
use Codeception\Internal\ModuleHooks;
use Codeception\Internal\Options;
use Codeception\Internal\Outcome;
use Codeception\Internal\PhpUnit;
use Codeception\Internal\RemoteCoverage;
use Codeception\Internal\Repetition;
use Codeception\Internal\SeparateProcess;
use Codeception\Internal\Status;
use Codeception\Internal\Terminated;
use Codeception\Internal\TestOrder;
use Codeception\Internal\TestRunner;
use Codeception\Lib\Di;
use Codeception\Lib\GroupManager;
use Codeception\Lib\ModuleContainer;
use Codeception\Lib\Notification;
use Codeception\Test\Loader;
use Codeception\Test\Metadata;
use Symfony\Component\EventDispatcher\EventDispatcher;

class SuiteManager
{
    /** Their loaders have done it. */
    private const array PRELOADED = [Test\Cest::class, Test\Cept::class, Test\Gherkin::class];

    public readonly Di $di;

    protected readonly ModuleContainer $moduleContainer;

    public readonly ModuleHooks $hooks;

    private readonly Suite $suite;

    private readonly array $settings;

    private readonly Options $options;

    private readonly ?string $actor;

    private bool $isBootstrapped = false;

    private ?GroupManager $groups = null;

    private ?array $configuredGroups = null;

    private int $addedTests = 0;

    /** @var array<string, true> */
    private array $excludedTests = [];

    public function __construct(private readonly EventDispatcher $dispatcher, string $name, array $settings, Options|array $options = [])
    {
        $options && !$options instanceof Options && throw new \InvalidArgumentException('Options of a suite have to be instances of ' . Options::class);
        $this->options = $options ?: new Options();
        $this->settings = $settings + ['name' => $name, 'namespace' => '', 'current_environment' => null] + Configuration::$defaultSuiteSettings;
        $this->actor = ActorGenerator::actorClass($this->settings);
        $this->di = new Di();
        $this->moduleContainer = new ModuleContainer($this->di, $this->settings);
        $this->hooks = new ModuleHooks($this->moduleContainer);
        $this->suite = new Suite($dispatcher);
        $this->suite->setBaseName($name);
        $this->suite->backupGlobals((bool) $this->settings['backup_globals']);
        $environment = $this->settings['current_environment'];
        $this->suite->setName(ltrim("{$this->settings['namespace']}.$name", '.') . ($environment ? " ($environment)" : ''));
    }

    public function getSuite(): Suite
    {
        return $this->suite;
    }

    public function getModuleContainer(): ModuleContainer
    {
        return $this->moduleContainer;
    }

    public function createModules(): void
    {
        foreach (Configuration::modules($this->settings) as $name) {
            $this->moduleContainer->create($name);
        }
        $this->moduleContainer->validateConflicts();
        $this->suite->setModules($this->moduleContainer->all());
    }

    public function initialize(): void
    {
        $this->createModules();
        $this->dispatcher->addSubscriber($this->hooks);
        $this->dispatcher->dispatch(new SuiteEvent($this->suite, $this->settings), Events::MODULE_INIT);
        foreach ($this->moduleContainer->all() as $module) {
            $module->_initialize();
        }
        $this->suite->setModules($this->moduleContainer->all());
        $this->loadBootstrap();
        if ($this->actor && !$this->options->noRebuild) {
            new ActorGenerator($this->settings, $this->moduleContainer)->build();
        }
        $this->dispatcher->dispatch(new SuiteEvent($this->suite, $this->settings), Events::SUITE_INIT);
    }

    public function loadBootstrap(): void
    {
        if ($this->isBootstrapped) {
            return;
        }
        $this->isBootstrapped = true;
        if ($bootstrap = $this->settings['bootstrap']) {
            $file = codecept_is_path_absolute($bootstrap) ? $bootstrap : $this->settings['path'] . $bootstrap;
            if (!is_file($file) && $bootstrap === Configuration::config()['settings']['bootstrap']) {
                Notification::warning("Bootstrap file $file of `settings: bootstrap:` doesn't exist", '');
                return;
            }
            is_file($file) || throw new ConfigurationException("Bootstrap file $file can't be loaded");
            Application::loadConsole();
            require_once $file;
        }
    }

    public function loadTests(?string $path = null): void
    {
        $this->loadBootstrap();
        $tests = $others = [];
        $current = [
            'actor' => $this->actor,
            'suite' => $this->settings['name'],
            'suite_namespace' => $this->settings['suite_namespace'] ?? '',
            'env' => (string) $this->settings['current_environment'],
            'modules' => $this->moduleContainer->all(),
        ];
        $services = $this->services();
        foreach ($this->read(static fn(Loader $loader) => $loader->loadTests($path)) as $test) {
            $metadata = $test->getMetadata();
            if ($this->options->filter?->accepts($test) === false || !$this->belongsHere($test, $metadata) || ($this->options->groups && !array_intersect($this->options->groups, $metadata->getGroups()))) {
                $others[] = $test;
                continue;
            }
            $metadata->setCurrent($current);
            $metadata->shareServices($services);
            if (!in_array($test::class, self::PRELOADED, true) && method_exists($test, 'preload')) {
                $test->preload();
            }
            $tests[] = $test;
        }
        $tests = [...$this->suite->getTests(), ...$tests];
        if (array_any($tests, static fn(TestInterface $test) => $test->getMetadata()->getDependencies() !== [])) {
            if ($this->options->completesTests) {
                $isComplete = $path === null || $path === '';
                $load = fn(string $name) => $isComplete ? [] : $this->read(static fn(Loader $loader) => $loader->loadTestsNamed($name));
                $dependencies = new Dependencies($others, $load, fn(TestInterface $test) => $this->belongsHere($test, $test->getMetadata()));
                $added = $dependencies->missingFor($tests);
                $this->excludedTests = $dependencies->excluded;
                $this->addedTests = count($added);
                foreach ($added as $test) {
                    $test->getMetadata()->setCurrent($current);
                    $test->getMetadata()->shareServices($services);
                    method_exists($test, 'preload') && !in_array($test::class, self::PRELOADED, true) && $test->preload();
                }
                array_push($tests, ...$added);
            }
            $tests = TestOrder::resolveDependencies($tests);
        }
        if ($this->options->shard) {
            $tests = $this->options->shard->select($tests);
        }
        if ($this->isShuffled()) {
            $tests = TestOrder::resolveDependencies(TestOrder::shuffle($tests, $this->options->seed));
        }
        $this->suite->setTests($this->options->completesTests && Attributes::$concernRunner ? Repetition::expand($tests) : $tests);
    }

    public function countAddedTests(): int
    {
        return $this->addedTests;
    }

    /**
     * @param callable(Loader): void $load
     * @return TestInterface[]
     */
    private function read(callable $load): array
    {
        $loader = new Loader($this->settings);
        mt_srand($this->options->seed);
        $load($loader);
        mt_srand();
        return $loader->getTests();
    }

    /** Whether the test can run in this environment, and wasn't excluded. */
    private function belongsHere(TestInterface $test, Metadata $metadata): bool
    {
        if ($metadata->getEnv() && !$this->matchesEnvironment($test, $this->settings['current_environment'])) {
            return false;
        }
        $this->configuredGroups ??= array_replace(Configuration::config()['groups'], $this->settings['groups']);
        $this->configuredGroups && $this->groups ??= new GroupManager($this->configuredGroups);
        $metadata->setGroups($this->groups ? $this->groups->groupsForTest($test) : $metadata->getGroups());
        return !$this->options->skipGroups || !array_intersect($this->options->skipGroups, $metadata->getGroups());
    }

    private function services(): array
    {
        return ['di' => clone $this->di, 'dispatcher' => $this->dispatcher, 'modules' => $this->moduleContainer];
    }

    public function isShuffled(): bool
    {
        return (bool) $this->settings['shuffle'];
    }

    private function matchesEnvironment(TestInterface $test, ?string $current): bool
    {
        $required = array_map(
            static fn(string $environments) => implode(',', array_filter(array_map(trim(...), explode(',', $environments)), static fn(string $environment) => $environment !== '')),
            $test->getMetadata()->getEnv(),
        );
        if (in_array('', $required, true)) {
            return true;
        }
        foreach ($required as $environments) {
            foreach (array_diff_key(array_flip(explode(',', $environments)), $this->settings['env'] ?? []) as $unknown => $_) {
                Notification::warning("Environment $unknown was not configured but used in test", Test\Descriptor::getTestFullName($test));
            }
        }
        return $current !== null && array_any($required, static fn(string $environments) => !array_diff(explode(',', $environments), explode(',', $current)));
    }

    /** @param (callable(Outcome): void)|null $report */
    public function run(ResultAggregator $result, ?callable $report = null, ?Coverage $coverage = null): void
    {
        $errorHandler = new Subscriber\ErrorHandler();
        $errorHandler->handle($event = new SuiteEvent($this->suite, $this->settings));
        $this->hooks->coverage = $coverage === null ? null : RemoteCoverage::create($this->moduleContainer, $this->settings, $coverage, $this->options->isSeparateProcess);
        $failure = null;
        try {
            $this->dispatcher->dispatch($event, Events::SUITE_BEFORE);
            $this->runTests($result, $report, $coverage);
        } catch (\Throwable $e) {
            $failure = $e;
        }
        try {
            $this->dispatcher->dispatch(new SuiteEvent($this->suite, $this->settings, $result), Events::SUITE_AFTER);
        } catch (\Throwable $e) {
            $failure ??= $e;
            $this->hooks->afterSuite();
        }
        $failure ??= $this->hooks->takeProblems()[0] ?? null;
        $errorHandler->onFinish($event);
        $failure && throw $failure;
    }

    private function runTests(ResultAggregator $result, ?callable $report, ?Coverage $coverage): void
    {
        $reportsUseless = (bool) $this->settings['report_useless_tests'];
        if ($reportsUseless && !PhpUnit::isInstalled()) {
            $reportsUseless = false;
            Notification::warning("'report_useless_tests' has no effect, as only PHPUnit counts assertions", '');
        }
        $tests = $this->suite->getTests();
        $services = ['di' => $this->di] + $this->services();
        $runner = new TestRunner($this->dispatcher, $this->hooks, $this->suite->getName(), $result, $reportsUseless, $tests, $this->options->isSeparateProcess ? null : $this->options->attempts ?? Options::attempts($this->settings['retry']), $services, $this->excludedTests);
        $result->remembersTests() && $result->forget(array_map(Test\Descriptor::getTestSignature(...), $tests));
        $separate = $this->options->isSeparateProcess || !Attributes::$concernRunner ? [] : array_filter($tests, SeparateProcess::isNeededFor(...));
        $process = $separate ? new SeparateProcess($this->settings, $this->options, $this->dispatcher) : null;
        // separate processes set classes up themselves
        $fixtures = new ClassFixtures(array_diff_key($tests, $separate));
        $memory = new Memory();
        try {
            foreach ($tests as $i => $test) {
                if ($result->shouldStop()) {
                    break;
                }
                $isSeparate = isset($separate[$i]);
                $isTestCase = $test instanceof Test\TestCaseWrapper && !$isSeparate;
                if ($this->suite->backupsGlobals && $isTestCase) {
                    $test->getTestCase()->setBackupGlobals(true);
                }
                $outcome = $runner->run($test, $isTestCase ? $fixtures->before($test) : null, $coverage, $isSeparate ? $process : null);
                $problem = $isTestCase ? $fixtures->after($test) : null;
                $isTerminated = $problem instanceof Terminated;
                if ($problem && !$isTerminated) {
                    $outcome = $outcome->withError($problem);
                }
                $result->add($outcome);
                $report && $report($outcome);
                $outcome->problemOfListener && throw $outcome->problemOfListener;
                $isTerminated && throw $problem;
                $problem && $this->dispatcher->dispatch(new FailEvent($test, $problem, $outcome->time), Events::TEST_ERROR);
                $outcome->status === Status::Success && $memory->release($test, $services);
            }
        } finally {
            $failure = $fixtures->finish();
        }
        $failure ??= $memory->failure;
        $failure && throw $failure;
    }
}
