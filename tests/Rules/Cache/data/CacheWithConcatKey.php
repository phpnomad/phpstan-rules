<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class CacheWithConcatKey
{
    public function __construct(private CacheStrategy $cache)
    {
    }

    public function doSomething(string $id): void
    {
        $this->cache->get('prefix_' . $id);
        $this->cache->set('item_' . $id, 'value', null);
    }
}
