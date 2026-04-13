<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di\data;

use PHPNomad\Di\Interfaces\CanSetContainer;
use PHPNomad\Di\Interfaces\InstanceProvider;

abstract class AbstractServiceContainer implements CanSetContainer
{
    abstract public function setContainer(InstanceProvider $container): mixed;
}
