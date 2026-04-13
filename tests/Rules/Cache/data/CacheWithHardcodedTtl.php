<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class CacheWithHardcodedTtl
{
    public function __construct(private CacheStrategy $cache)
    {
    }

    public function doSomething(): void
    {
        $this->cache->set('key', 'value', 3600);
    }
}
