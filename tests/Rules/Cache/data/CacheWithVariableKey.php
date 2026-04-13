<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class CacheWithVariableKey
{
    public function __construct(private CacheStrategy $cache)
    {
    }

    public function doSomething(string $key): void
    {
        $this->cache->get($key);
        $this->cache->get('static_key');
    }
}
