<?php

namespace Novatorius\Fixture\Contacts\Core;

use Symfony\Component\HttpFoundation\Request;
use GuzzleHttp\Client;

class CoreUsesThirdParty
{
    public function fetch(Request $request): void
    {
        $client = new Client();
    }
}
