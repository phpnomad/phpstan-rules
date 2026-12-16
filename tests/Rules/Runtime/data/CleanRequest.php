<?php

namespace Fixture\Runtime;

class CleanRequest
{
    public function handle(array $server, array $query): string
    {
        $local = ['a' => 1];

        return $server['x'] . ($query['q'] ?? '') . $local['a'];
    }
}
