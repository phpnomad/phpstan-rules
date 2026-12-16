<?php

namespace Fixture\Runtime;

class Constants
{
    private static array $map = ['a' => 1, 'b' => 2];
    public static int $limit = 10;
    public const NAME = 'x';

    public static function get(string $key): int
    {
        $copy = self::$map;
        $copy[$key] = self::$limit;

        return $copy[$key];
    }
}
