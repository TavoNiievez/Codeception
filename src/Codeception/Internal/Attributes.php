<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Exception\InvalidTestException;
use Codeception\Util\Annotation;

final class Attributes
{
    private const array ALIASES = [
        'examplerow' => 'example',
        'testwith' => 'example',
        'testwithjson' => 'example',
        'dataproviderexternal' => 'dataprovider',
        'dataproviderclosure' => 'dataprovider',
        'small' => 'group',
        'medium' => 'group',
        'large' => 'group',
        'ticket' => 'group',
        'dependsonclass' => 'depends',
        'dependsonclassusingdeepclone' => 'depends',
        'dependsonclassusingshallowclone' => 'depends',
        'dependsexternal' => 'depends',
        'dependsusingdeepclone' => 'depends',
        'dependsusingshallowclone' => 'depends',
        'dependsexternalusingdeepclone' => 'depends',
        'dependsexternalusingshallowclone' => 'depends',
    ];

    /** @var array<class-string, array<string, list<mixed>>> */
    private static array $classes = [];

    /** Attributes that change how often or where a test is run. */
    private const array OF_RUNNER = ['repeat' => 1, 'retry' => 1, 'runinseparateprocess' => 1, 'runtestsinseparateprocesses' => 1];

    /** Whether any test has one of them. Most projects have none, so nobody needs to ask each test. */
    public static bool $concernRunner = false;

    /** @return array<string, list<mixed>> */
    public static function ofMethod(\ReflectionClass $class, string $method): array
    {
        $ofClass = self::ofClass($class);
        $own = self::read($class->getMethod($method));
        return $ofClass && $own ? array_merge_recursive($ofClass, $own) : $ofClass + $own;
    }

    public static function ofClass(\ReflectionClass $class): array
    {
        return self::$classes[$class->name] ??= self::inherited($class) + array_diff_key(self::read($class), ['before' => 1, 'after' => 1, 'example' => 1, 'dataprovider' => 1]);
    }

    /** The only attribute that PHPUnit also takes from parent classes. */
    private static function inherited(\ReflectionClass $class): array
    {
        for ($parent = $class->getParentClass(); $parent; $parent = $parent->getParentClass()) {
            if ($parent->getAttributes(\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses::class)) {
                self::$concernRunner = true;
                return ['runtestsinseparateprocesses' => [true]];
            }
        }
        return [];
    }

    private static function read(\ReflectionClass|\ReflectionMethod $reflection): array
    {
        $attributes = $reflection->getAttributes();
        $comment = $reflection->getDocComment();
        if (!$attributes && !$comment) {
            return [];
        }
        $params = $examples = [];
        foreach ($attributes as $attribute) {
            if (!preg_match('~^(?:Codeception\\\\Attribute|PHPUnit\\\\Framework\\\\Attributes)\\\\(\w+)$~', $attribute->getName(), $match)) {
                continue;
            }
            $name = strtolower($match[1]);
            self::$concernRunner = self::$concernRunner || isset(self::OF_RUNNER[$name]);
            if ($name === 'examples') {
                $examples[] = $attribute->getArguments();
                continue;
            }
            $key = self::ALIASES[$name] ?? $name;
            $params[$key] ??= [];
            foreach (self::values($name, $attribute->getArguments()) as $index => $value) {
                is_string($index) && !array_key_exists($index, $params[$key]) ? $params[$key][$index] = $value : $params[$key][] = $value;
            }
        }
        $examples = array_values(array_filter($examples));
        if (count($examples) === 1 && array_is_list($examples[0]) && array_all($examples[0], static fn(mixed $argument) => is_array($argument))) {
            $examples = $examples[0];
        }
        if ($examples) {
            $params['example'] = [...$examples, ...$params['example'] ?? []];
        }
        foreach ($comment ? self::fromComment($comment) : [] as $name => $values) {
            $isAdded = in_array($name, ['group', 'env', 'depends', 'prepare'], true);
            $params[$name] = $isAdded ? [...$params[$name] ?? [], ...$values] : $params[$name] ?? $values;
        }
        return $params;
    }

    private static function values(string $attribute, array $arguments): array
    {
        $values = array_values($arguments);
        return match ($attribute) {
            'examplerow' => [$arguments],
            'testwith' => [$arguments['name'] ?? $arguments[1] ?? 0 => $arguments['data'] ?? $arguments[0]],
            'testwithjson' => [$arguments['name'] ?? $arguments[1] ?? 0 => json_decode($arguments['json'] ?? $arguments[0], true, flags: JSON_THROW_ON_ERROR)],
            'dataprovider' => [$arguments['methodName'] ?? $values[0]],
            'dataproviderexternal' => [($arguments['className'] ?? $arguments[0]) . '::' . ($arguments['methodName'] ?? $arguments[1])],
            'dependsonclass', 'dependsonclassusingdeepclone', 'dependsonclassusingshallowclone' => ["$values[0]::class"],
            'dependsexternal' => [($arguments['className'] ?? $arguments[0]) . ':' . ($arguments['methodName'] ?? $arguments[1])],
            'dependsusingdeepclone' => ["clone $values[0]"],
            'dependsusingshallowclone' => ["shallow clone $values[0]"],
            'dependsexternalusingdeepclone' => ['clone ' . self::values('dependsexternal', $arguments)[0]],
            'dependsexternalusingshallowclone' => ['shallow clone ' . self::values('dependsexternal', $arguments)[0]],
            'small', 'medium', 'large' => [$attribute],
            'ignoredeprecations' => [[$values[0] ?? null]],
            'withouterrorhandler', 'runinseparateprocess', 'runtestsinseparateprocesses' => [true],
            'repeat' => [[self::number('Repeat', $arguments['times'] ?? $arguments[0] ?? null), self::number('Repeat', $arguments['failureThreshold'] ?? $arguments[1] ?? 1)]],
            'retry' => [[self::number('Retry', $arguments['maxAttempts'] ?? $arguments[0] ?? null)]],
            'skip', 'incomplete' => [$values[0] ?? ''],
            default => array_merge(...array_map(static fn(mixed $value) => is_array($value) ? array_values($value) : [$value], $values)),
        };
    }

    private static function number(string $attribute, mixed $value): int
    {
        return is_int($value) && $value > 0 ? $value : throw new InvalidTestException("#[$attribute] needs a number greater than zero");
    }

    public static function fromComment(string $comment): array
    {
        $params = [];
        foreach (Annotation::fetchAllAnnotationsFromDocblock($comment) as $name => $values) {
            $key = strtolower($name);
            $params[$key] = [...$params[$key] ?? [], ...match (true) {
                $key === 'group' => array_filter(explode(' ', strtr(implode(' ', $values), ",\t", '  ')), static fn(string $group) => $group !== ''),
                $key === 'env' => array_map(static fn(string $names) => str_replace(' ', '', $names), $values),
                in_array($key, ['depends', 'before', 'after', 'prepare', 'dataprovider'], true) => array_filter($values),
                default => $values,
            }];
        }
        return $params;
    }
}
