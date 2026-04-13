<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di\data;

use PHPNomad\Di\Interfaces\CanSetContainer;
use PHPNomad\Di\Interfaces\InstanceProvider;

class ServiceWithoutTrait implements CanSetContainer
{
    public function setContainer(InstanceProvider $container): mixed
    {
        return $this;
    }
}
