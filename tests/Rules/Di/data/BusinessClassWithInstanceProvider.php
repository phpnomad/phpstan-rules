<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di\data;

use PHPNomad\Di\Interfaces\InstanceProvider;

class BusinessClassWithInstanceProvider
{
    public function __construct(private InstanceProvider $container)
    {
    }

    public function doSomething(): void
    {
        $service = $this->container->get(SomeService::class);
    }
}
