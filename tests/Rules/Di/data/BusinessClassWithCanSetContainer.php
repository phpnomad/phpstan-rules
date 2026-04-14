<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di\data;

use PHPNomad\Di\Interfaces\CanSetContainer;
use PHPNomad\Di\Traits\HasSettableContainer;

class BusinessClassWithCanSetContainer implements CanSetContainer
{
    use HasSettableContainer;

    public function doSomething(): void
    {
        $service = $this->container->get(SomeService::class);
    }
}
