<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database\data;

class ClassWithRawSql
{
    public function getUsers(): array
    {
        $sql = "SELECT * FROM users WHERE active = 1";
        return [];
    }

    public function deleteOld(): void
    {
        $query = "DELETE FROM logs WHERE created_at < NOW()";
    }

    public function safeString(): string
    {
        return "This is just a regular string";
    }
}
