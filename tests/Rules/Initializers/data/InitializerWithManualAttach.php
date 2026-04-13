<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Initializers\data;

use PHPNomad\Events\Interfaces\EventStrategy;
use PHPNomad\Loader\Interfaces\Loadable;

class ManualInitializer implements Loadable
{
    public function __construct(private EventStrategy $events)
    {
    }

    public function load(): void
    {
        $this->events->attach('some.event', function () {});
    }
}
