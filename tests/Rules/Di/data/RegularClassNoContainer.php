<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di\data;

class RegularClassNoContainer
{
    public function doSomething(): void
    {
        // No container usage at all
    }
}
