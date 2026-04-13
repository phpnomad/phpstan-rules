<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events\data;

use PHPNomad\Events\Interfaces\EventStrategy;
use PHPNomad\Events\Interfaces\Event;

class EventDispatcher
{
    public function __construct(private EventStrategy $events)
    {
    }

    public function handle(Event $event): void
    {
        $this->events->broadcast($event);
    }
}
