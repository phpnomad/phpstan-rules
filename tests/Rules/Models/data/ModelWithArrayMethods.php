<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Models\data;

use PHPNomad\Datastore\Interfaces\DataModel;

final class ModelWithArrayMethods implements DataModel
{
    public function __construct(
        public readonly int $id,
        public readonly string $name
    ) {
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name];
    }

    public static function fromArray(array $data): self
    {
        return new self($data['id'], $data['name']);
    }
}
