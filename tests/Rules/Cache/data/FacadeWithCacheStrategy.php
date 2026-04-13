<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache\data;

use PHPNomad\Cache\Interfaces\CacheStrategy;
use PHPNomad\Facade\Abstracts\Facade;

class FacadeWithCacheStrategy extends Facade
{
    public function __construct(private CacheStrategy $cache)
    {
        /* for testing */
    }

    protected function abstractInstance(): string
    {
        return CacheStrategy::class;
    }
}
