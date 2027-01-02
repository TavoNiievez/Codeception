<?php

declare(strict_types=1);

namespace Codeception\Internal;

use PHPUnit\Event\Event;

trait RecordsEvents
{
    /** @param \Closure(Event): void $record */
    public function __construct(private readonly \Closure $record)
    {
    }

    public function notify(Event $event): void
    {
        ($this->record)($event);
    }
}
