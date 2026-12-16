<?php

namespace Fixture\Runtime;

class Counter
{
    public static int $count = 0;
    public static array $items = [];
    private static array $cache = [];
    protected static ?string $name = null;
    private static array $byRef = [];
    private static int $neverWritten = 5;
    private static array $list = [];
    private static array $unsetMe = ['a' => 1];
    private static int $down = 1;

    public static function increment(): void
    {
        self::$count++;
    }

    public static function add(string $item): void
    {
        static::$items[] = $item;
    }

    public static function remember(string $key): array
    {
        self::$cache[$key] ??= [];

        return self::$cache[$key];
    }

    public static function setName(string $name): void
    {
        self::$name = $name;
    }

    public static function sortIt(): void
    {
        sort(self::$byRef);
    }

    public static function read(): int
    {
        return self::$neverWritten + count(self::$unsetMe);
    }

    public static function destructure(): void
    {
        [self::$list[0], self::$list[1]] = [1, 2];
    }

    public static function forget(): void
    {
        unset(self::$unsetMe['a']);
        self::$down--;
    }
}

class Writer
{
    public static function reset(): void
    {
        Counter::$items = [];
    }
}
