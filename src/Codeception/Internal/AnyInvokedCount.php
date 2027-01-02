<?php

declare(strict_types=1);

namespace Codeception\Internal;

use PHPUnit\Framework\MockObject\Rule\InvocationOrder;

/** Takes the place of the rule that PHPUnit 14 removed, as codeception/stub 4.3 needs it. */
final class AnyInvokedCount extends InvocationOrder
{
    public function toString(): string
    {
        return 'invoked zero or more times';
    }

    public function matches(mixed $invocation): bool
    {
        return true;
    }

    public function verify(): void
    {
    }
}
