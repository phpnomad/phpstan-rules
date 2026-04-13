<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;
use PHPNomad\Facade\Abstracts\Facade;

class CacheGetFacade extends Facade
{
    private CacheStrategy $cache;

    protected function abstractInstance(): string
    {
        return CacheStrategy::class;
    }

    public function loadFromCache(string $key): mixed
    {
        return $this->cache->get($key);
    }
}
