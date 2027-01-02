<?php

declare(strict_types=1);

namespace Codeception\Internal;

use Codeception\Step;

/**
 * Carries values to another process, also if they contain something that can't be serialized.
 * Exceptions and steps are copied property by property, without the ones that can't, and remain the same object wherever they are used.
 */
final class Replica
{
    /** Arrays may contain themselves, even several times. */
    private const int MAX_DEPTH = 32;
    private const int MAX_ITEMS = 20_000;

    /** In the value of a single property. */
    private int $items = 0;

    /** @var array<int, array{classes: list<class-string>, properties: array<class-string, array<string, array>>}> */
    private array $objects = [];

    /** @var array<int, object> keeps their ids from being used again, or what has been created of them */
    private array $instances = [];

    private function __construct()
    {
    }

    public static function pack(mixed $value): string
    {
        $replica = new self();
        $packed = $replica->reduce($value);
        return serialize([$replica->objects, $packed]);
    }

    public static function unpack(string $text): mixed
    {
        $replica = new self();
        [$replica->objects, $packed] = unserialize($text, ['allowed_classes' => false]);
        return $replica->create($packed);
    }

    /** @return array{string, mixed} */
    private function reduce(mixed $value, int $depth = 0): array
    {
        $this->items = $depth === 0 ? 0 : $this->items + 1;
        if (is_array($value)) {
            return $depth > self::MAX_DEPTH || $this->items > self::MAX_ITEMS ? ['lost', '...'] : ['array', array_map(fn(mixed $item) => $this->reduce($item, $depth + 1), $value)];
        }
        if (!is_object($value)) {
            return ['value', is_resource($value) ? get_debug_type($value) : $value];
        }
        if ($value instanceof \Throwable || $value instanceof Step) {
            return ['object', $this->copy($value)];
        }
        try {
            return ['serialized', serialize($value)];
        } catch (\Throwable) {
            return ['lost', get_debug_type($value)];
        }
    }

    private function copy(object $object): int
    {
        $id = spl_object_id($object);
        if (isset($this->instances[$id])) {
            return $id;
        }
        $this->instances[$id] = $object;
        $this->objects[$id] = ['classes' => [$object::class, ...array_values(class_parents($object) ?: [])], 'properties' => []];
        foreach ($this->objects[$id]['classes'] as $class) {
            foreach (new \ReflectionClass($class)->getProperties() as $property) {
                if ($property->class !== $class || $property->isStatic() || $property->isVirtual() || !$property->isInitialized($object)) {
                    continue;
                }
                $value = $property->getRawValue($object);
                if ($object instanceof \Throwable && $property->name === 'trace') {
                    $value = array_map(static fn(array $frame) => array_diff_key($frame, ['args' => 1, 'object' => 1]), $value);
                }
                $reduced = $this->reduce($value);
                if ($reduced[0] !== 'lost') {
                    $this->objects[$id]['properties'][$class][$property->name] = $reduced;
                }
            }
        }
        return $id;
    }

    /** @param array<int, mixed> $packed type and value */
    private function create(array $packed): mixed
    {
        [$type, $value] = [$packed[0] ?? '', $packed[1] ?? null];
        return match ($type) {
            'array' => array_map($this->create(...), $value),
            'object' => $this->instances[$value] ?? $this->instantiate($value),
            'serialized' => unserialize($value),
            default => $value,
        };
    }

    private function instantiate(int $id): object
    {
        ['classes' => $classes, 'properties' => $properties] = $this->objects[$id];
        // the class may only exist in the other process
        $class = array_find($classes, static fn(string $class) => class_exists($class) && !new \ReflectionClass($class)->isAbstract()) ?? \stdClass::class;
        $this->instances[$id] = $object = new \ReflectionClass($class)->newInstanceWithoutConstructor();
        foreach ($properties as $declaring => $values) {
            foreach (is_a($object, $declaring) ? $values : [] as $name => $packed) {
                try {
                    new \ReflectionProperty($declaring, $name)->setRawValue($object, $this->create($packed));
                } catch (\Throwable) { // what it refers to only exists in the other process
                }
            }
        }
        return $object;
    }
}
