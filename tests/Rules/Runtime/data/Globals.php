<?php

namespace Fixture\Runtime;

class ReadsRequest
{
    public function handle(): array
    {
        $a = $_SERVER['REQUEST_URI'];
        $b = $_GET['q'] ?? null;
        $_POST['x'] = 1;
        $c = isset($_COOKIE['c']);
        $d = $_FILES;
        $e = $_REQUEST;
        $f = $_SESSION['u'];
        $g = $GLOBALS['foo'];
        $h = $_ENV['x'];

        return [$a, $b, $c, $d, $e, $f, $g, $h];
    }

    public function viaGlobal(): void
    {
        global $thing;
    }
}
