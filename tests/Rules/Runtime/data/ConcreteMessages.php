<?php

namespace Fixture\Runtime\Concrete;

use Fixture\Runtime\Http\AppRequest;
use Fixture\Runtime\Http\AppResponse;
use PHPNomad\Http\Interfaces\Response;

class SecurityHeaders
{
    private ?AppResponse $last = null;
    private ?Response $any = null;

    public function apply(AppResponse $response, ?AppRequest $request = null, Response|string|null $other = null): void
    {
    }

    public function check(Response $response): bool
    {
        return $response instanceof AppResponse || $response instanceof Response;
    }
}

function sendWith(AppResponse $response): void
{
}

$addHeaders = static function (AppResponse $response): AppResponse {
    return $response;
};

$passThrough = static fn(Response $response): Response => $response;
