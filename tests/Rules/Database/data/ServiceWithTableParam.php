<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database\data;

class ServiceWithTableParam {
    public function __construct(private ConcreteTable $table) {}
}
