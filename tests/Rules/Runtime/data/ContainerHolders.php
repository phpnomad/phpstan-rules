<?php

namespace Fixture\Runtime;

use PHPNomad\Di\Interfaces\InstanceProvider;
use PHPNomad\Facade\Abstracts\Facade;
use PHPNomad\Singleton\Traits\WithInstance;

class Holder
{
    private static ?InstanceProvider $container = null;

    public static function use(InstanceProvider $container): void
    {
        self::$container = $container;
    }
}

class Singleton
{
    use WithInstance;
}

final class MyFacade extends Facade
{
    protected static $instance;

    protected function abstractInstance(): string
    {
        return 'x';
    }

    public static function boot(): void
    {
        static::$instance = new self();
    }
}
