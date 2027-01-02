<?php

declare(strict_types=1);

use Codeception\Internal\C3Report;
use Codeception\Internal\PhpUnit;

// comes after the autoloader of Composer, so it is only asked for classes that aren't installed
spl_autoload_register(static fn(string $class) => $class === 'PHP_CodeCoverage' ? C3Report::replaceAll() : PhpUnit::loadRemovedClass($class));
