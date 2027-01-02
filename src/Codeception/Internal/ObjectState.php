<?php

declare(strict_types=1);

namespace Codeception\Internal;

/** The values that the properties of an object had at some time, to give them back to the same object. */
final readonly class ObjectState
{
    /** @var list<array{\ReflectionProperty, bool, mixed}> */
    private array $properties;

    public function __construct(private object $object)
    {
        $properties = [];
        for ($class = new \ReflectionClass($object); $class; $class = $class->getParentClass()) {
            foreach ($class->getProperties() as $property) {
                if ($property->class === $class->name && !$property->isStatic() && !$property->isReadOnly() && !$property->isVirtual()) {
                    $isInitialized = $property->isInitialized($object);
                    $properties[] = [$property, $isInitialized, $isInitialized ? $property->getRawValue($object) : null];
                }
            }
        }
        $this->properties = $properties;
    }

    public function restore(): void
    {
        foreach ($this->properties as [$property, $wasInitialized, $value]) {
            if ($wasInitialized) {
                $property->setRawValue($this->object, $value);
            } elseif ($property->isInitialized($this->object)) {
                $name = $property->name;
                (function () use ($name): void {
                    unset($this->$name);
                })->bindTo($this->object, $property->class)?->__invoke();
            }
        }
    }
}
