<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Models\data;

use PHPNomad\Datastore\Interfaces\DataModel;

class NonFinalModel implements DataModel
{
    public function __construct(
        public readonly int $id,
        public readonly string $name
    ) {
    }
}
