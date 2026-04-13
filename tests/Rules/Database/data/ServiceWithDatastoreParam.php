<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database\data;

use PHPNomad\Datastore\Interfaces\Datastore;

class ServiceWithDatastoreParam {
    public function __construct(private Datastore $datastore) {}
}
