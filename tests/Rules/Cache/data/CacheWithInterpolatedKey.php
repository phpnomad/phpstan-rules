<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class CacheWithInterpolatedKey
{
    public function __construct(private CacheStrategy $cache)
    {
    }

    public function doSomething(string $id): void
    {
        $this->cache->get("prefix_{$id}");
    }
}
