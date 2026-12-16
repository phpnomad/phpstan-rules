<?php

// A script with no class: a CLI tool or a front controller may exit.
$code = (int) ($argv[1] ?? 0);

$finish = static function () use ($code): void {
    exit($code);
};

exit($code);
