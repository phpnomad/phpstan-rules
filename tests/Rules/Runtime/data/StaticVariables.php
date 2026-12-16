<?php

namespace Fixture\Runtime;

class Memo
{
    public function value(): int
    {
        static $cached = null, $other = 0;

        return $cached ??= 1;
    }

    public function fine(): callable
    {
        return static fn(): int => 1;
    }
}

function helper(): int
{
    static $calls = 0;

    return ++$calls;
}
