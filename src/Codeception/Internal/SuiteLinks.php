<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Test\Descriptor;
use Codeception\TestInterface;

/**
 * Tests that have to run on the same machine, because they depend on those of earlier suites, or are needed by the same test.
 * Suites are loaded one after another, so this only looks at the text of their files. Names it doesn't
 * understand do no harm: the test that depends on them fails, and tells why.
 */
final class SuiteLinks
{
    /** @var array<string, string> parents in a forest, where trees are names that belong together */
    private array $parents = [];

    /** @var array<string, true> names that tests depend on */
    private array $needed = [];

    /** @param string[] $directories of the suites, in the order they run */
    public function __construct(array $directories)
    {
        foreach (array_unique(array_slice(array_values($directories), 1)) as $directory) {
            foreach (is_dir($directory) ? self::filesIn($directory) : [] as $file) {
                $code = (string) file_get_contents($file);
                stripos($code, 'depends') === false || $this->read($code, basename($file, '.php'));
            }
        }
        foreach (array_keys($this->parents) as $name) {
            $class = strstr($name, ':', true); // some depend on all tests of a class
            $class !== false && isset($this->needed[$class]) && $this->connect($class, $name);
        }
    }

    /** @return iterable<string> */
    private static function filesIn(string $directory): iterable
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::CURRENT_AS_PATHNAME));
        return new \CallbackFilterIterator($files, static fn(string $path) => str_ends_with($path, '.php'));
    }

    /** Connects each method with the tests it depends on, which are named in front of it. */
    private function read(string $code, string $file): void
    {
        preg_match_all('~(?<![\w$:>-])class\s+(?!extends\b|implements\b)(?<class>\w+)(?=\s*(?:\{|extends\b|implements\b))|@depends\s+(?:(?:shallow ?)?clone\s+|!clone\s+|!shallowClone\s+)?(?<annotation>[\w\\\\:]+)|\bDepends\w*\s*\((?<attribute>[^()]*)\)|\bfunction\s+(?<method>\w+)~i', $code, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $methods = array_flip(array_filter(array_column($matches, 'method')));
        $class = '';
        $names = [];
        foreach ($matches as $match) {
            if ($match['class'] !== null) {
                $class = $match['class'];
            } elseif ($match['method'] === null) {
                array_push($names, ...$match['annotation'] !== null ? [$match['annotation']] : self::namesIn((string) $match['attribute']));
            } else {
                foreach ($names as $name) {
                    $this->need("$class:$match[method]", isset($methods[$name]) ? "$class:$name" : self::shorten($name));
                }
                $names = [];
            }
        }
        foreach ($class === '' ? $names : [] as $name) { // of a Cept
            $this->need($file, self::shorten($name));
        }
    }

    /** @return string[] */
    private static function namesIn(string $arguments): array
    {
        // a class may be followed by the name of its method
        preg_match_all('~([\w\\\\]+)::class(?:\s*,\s*(?:\w+:\s*)?[\'"](\w+)[\'"])?|[\'"]([^\'"]+)[\'"]~', $arguments, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        return array_map(static fn(array $match) => $match[3] ?? $match[1] . ($match[2] === null ? '::class' : ":$match[2]"), $matches);
    }

    /** Classes may be imported or not, so only their last part is compared. */
    private static function shorten(string $name): string
    {
        $name = preg_replace('~:+(?:class$)?~', ':', $name) ?? $name;
        return rtrim(preg_replace('~^.*\\\\~', '', $name) ?? $name, ':');
    }

    private function root(string $name): string
    {
        $this->parents[$name] ??= $name;
        while ($this->parents[$name] !== $name) {
            $name = $this->parents[$name] = $this->parents[$this->parents[$name]];
        }
        return $name;
    }

    private function need(string $test, string $name): void
    {
        $this->needed[$name] = true;
        $this->connect($test, $name);
    }

    private function connect(string $a, string $b): void
    {
        $this->parents[$this->root($a)] = $this->root($b);
    }

    /** The same for all tests that have to run on one machine, null if this doesn't matter. */
    public function of(TestInterface $test): ?string
    {
        if (!$this->parents) {
            return null;
        }
        $name = self::shorten(Descriptor::getTestSignature($test));
        $class = (string) strstr($name, ':', true);
        return match (true) {
            isset($this->parents[$name]) => $this->root($name),
            isset($this->needed[$class]) => $this->root($class),
            default => null,
        };
    }
}
