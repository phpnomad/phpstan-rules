<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database\data;

use PHPNomad\Database\Interfaces\QueryBuilder;
use PHPNomad\Datastore\Interfaces\Datastore;
use PHPNomad\Datastore\Interfaces\DataModel;

class OrderDatastore implements Datastore
{
    public function __construct(private QueryBuilder $qb)
    {
    }

    public function findOrders(): void
    {
        $this->qb->select('id', 'name');
    }
}
