<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Controllers\data;

class NonControllerWithGetResponse
{
    public function getResponse(): array
    {
        return ['data' => 'value'];
    }
}
