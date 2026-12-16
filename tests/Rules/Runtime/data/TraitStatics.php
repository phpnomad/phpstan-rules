<?php

namespace Fixture\Runtime;

trait SharedState
{
    private static array $registry = [];

    public static function register(string $key): void
    {
        self::$registry[] = $key;
    }
}

class UsesSharedState
{
    use SharedState;
}

class AlsoUsesSharedState
{
    use SharedState;
}
