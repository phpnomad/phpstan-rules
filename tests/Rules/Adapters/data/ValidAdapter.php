<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Adapters\data;

use PHPNomad\Datastore\Interfaces\DataModel;
use PHPNomad\Datastore\Interfaces\ModelAdapter;

class UserAdapter implements ModelAdapter
{
    /** @param array<string, mixed> $array */
    public function toModel(array $array): DataModel
    {
        // stub
    }

    /** @return array<string, mixed> */
    public function toArray(DataModel $model): array
    {
        return [];
    }
}
