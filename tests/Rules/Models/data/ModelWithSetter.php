<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Models\data;

use PHPNomad\Datastore\Interfaces\DataModel;

final class ModelWithSetter implements DataModel
{
    public readonly int $id;
    protected string $name;

    public function __construct(int $id, string $name)
    {
        $this->id = $id;
        $this->name = $name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
