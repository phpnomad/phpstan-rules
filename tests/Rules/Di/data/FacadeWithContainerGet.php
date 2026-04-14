<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di\data;

use PHPNomad\Facade\Abstracts\Facade;

class FacadeWithContainerGet extends Facade
{
    protected function abstractInstance(): string
    {
        return SomeService::class;
    }

    public function doSomething(): object
    {
        return $this->container->get(SomeService::class);
    }
}
