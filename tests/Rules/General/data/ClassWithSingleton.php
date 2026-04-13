<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\General\data;

class ClassWithSingleton
{
    public function doSomething(): void
    {
        $cache = SomeService::instance();
    }
}

class SomeService
{
    public static function instance(): self
    {
        return new self();
    }
}
