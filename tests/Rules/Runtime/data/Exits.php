<?php

namespace Fixture\Runtime\Exits;

class DownloadController
{
    public function stream(): void
    {
        echo 'body';
        exit;
    }

    public function fail(): void
    {
        die('failed');
    }

    public function later(): callable
    {
        return static function (): void {
            exit(1);
        };
    }
}

function helper(): void
{
    exit(2);
}
