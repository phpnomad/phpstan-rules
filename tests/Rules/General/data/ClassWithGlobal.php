<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\General\data;

class ClassWithGlobal
{
    public function doSomething(): void
    {
        global $wpdb;
    }
}
