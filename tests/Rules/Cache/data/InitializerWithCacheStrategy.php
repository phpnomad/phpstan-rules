<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;
use PHPNomad\Loader\Interfaces\Loadable;

class InitializerWithCacheStrategy implements Loadable
{
    public function __construct(private CacheStrategy $cache)
    {
    }

    public function load(): void
    {
    }
}
