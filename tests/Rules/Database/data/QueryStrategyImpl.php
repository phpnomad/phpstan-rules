<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database\data;

use PHPNomad\Database\Interfaces\QueryBuilder;
use PHPNomad\Database\Interfaces\QueryStrategy;

class MysqlQueryStrategy implements QueryStrategy
{
    public function query(QueryBuilder $builder): array
    {
        $builder->build();
        return [];
    }
}
