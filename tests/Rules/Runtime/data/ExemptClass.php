<?php

namespace Fixture\Runtime;

class ExemptedByName
{
    private static int $n = 0;

    public static function bump(): void
    {
        static $calls = 0;
        self::$n++;
        $x = $_GET['a'];
    }
}
