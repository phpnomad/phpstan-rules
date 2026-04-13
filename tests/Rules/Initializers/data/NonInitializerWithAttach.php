<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Initializers\data;

use PHPNomad\Events\Interfaces\EventStrategy;

class RegularService
{
    public function __construct(private EventStrategy $events)
    {
    }

    public function doSomething(): void
    {
        $this->events->attach('event', function () {});
    }
}
