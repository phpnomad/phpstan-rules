<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class CacheWithVariableTtl
{
    private const TTL = 3600;

    public function __construct(private CacheStrategy $cache)
    {
    }

    public function doSomething(): void
    {
        $ttl = 3600;
        $this->cache->set('key', 'value', $ttl);
        $this->cache->set('key', 'value', null);
        $this->cache->set('key', 'value', self::TTL);
    }
}
