<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class ProductService
{
    public function __construct(private CacheStrategy $cache)
    {
    }

    public function getProduct(string $id): mixed
    {
        return $this->cache->get('product_' . $id);
    }
}
