<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database\data;

use PHPNomad\Datastore\Interfaces\Datastore;

class DatastoreUsingTable implements Datastore {
    public function __construct(private AnotherConcreteTable $table) {}
}
