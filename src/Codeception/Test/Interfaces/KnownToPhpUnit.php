<?php

declare(strict_types=1);

namespace Codeception\Test\Interfaces;

// module-webdriver 4 rejects tests without SelfDescribing
if (interface_exists(\PHPUnit\Framework\Test::class)) {
    interface KnownToPhpUnit extends \PHPUnit\Framework\Test, \PHPUnit\Framework\SelfDescribing
    {
    }
} else {
    interface KnownToPhpUnit
    {
    }
}
