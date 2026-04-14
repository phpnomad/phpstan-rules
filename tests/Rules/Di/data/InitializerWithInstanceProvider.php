<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di\data;

use PHPNomad\Di\Interfaces\InstanceProvider;
use PHPNomad\Events\Interfaces\HasListeners;

class InitializerWithInstanceProvider implements HasListeners
{
    public function __construct(private InstanceProvider $container)
    {
    }

    public function getListeners(): array
    {
        return [];
    }

    public function doSomething(): void
    {
        $service = $this->container->get(SomeService::class);
    }
}
