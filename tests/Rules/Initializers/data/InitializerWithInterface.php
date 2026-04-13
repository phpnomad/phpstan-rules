<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Initializers\data;

use PHPNomad\Events\Interfaces\HasListeners;
use PHPNomad\Loader\Interfaces\Loadable;

class ProperInitializer implements Loadable, HasListeners
{
    public function load(): void
    {
    }

    public function getListeners(): array
    {
        return [];
    }
}
