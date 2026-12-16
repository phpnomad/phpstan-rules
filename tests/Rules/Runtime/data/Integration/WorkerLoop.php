<?php

namespace Fixture\Runtime\Integration;

class WorkerLoop
{
    private static int $handled = 0;

    public function run(): void
    {
        static $started = false;
        self::$handled++;
        $started = true;
        $uri = $_SERVER['REQUEST_URI'];
        global $wpdb;
    }
}
