<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database\data;

use PHPNomad\Database\Interfaces\QueryBuilder;

class OrderService
{
    public function __construct(private QueryBuilder $qb)
    {
    }

    public function findOrders(): void
    {
        $this->qb->select('id', 'name');
    }
}
