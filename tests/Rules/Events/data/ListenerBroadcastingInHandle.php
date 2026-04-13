<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events\data;

use PHPNomad\Events\Interfaces\CanHandle;
use PHPNomad\Events\Interfaces\Event;
use PHPNomad\Events\Interfaces\EventStrategy;

class ListenerThatBroadcasts implements CanHandle
{
    public function __construct(private EventStrategy $events)
    {
    }

    public function handle(Event $event): void
    {
        $this->events->broadcast($event);
    }
}
