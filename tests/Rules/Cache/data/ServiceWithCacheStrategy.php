<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;

class ServiceWithCacheStrategy
{
    public function __construct(private CacheStrategy $cache)
    {
    }

    public function getOrder(): void
    {
    }
}
