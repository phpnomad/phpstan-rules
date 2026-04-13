<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class CacheStrategyImpl implements CacheStrategy
{
    public function get(string $key): mixed
    {
        return null;
    }

    public function set(string $key, mixed $value, ?int $ttl): void
    {
    }

    public function delete(string $key): void
    {
    }

    public function exists(string $key): bool
    {
        return false;
    }

    public function clear(): void
    {
    }
}
