<?php

namespace Fixture\Runtime\Construction;

use Fixture\Runtime\Http\AppRequest;

class Dispatcher
{
    public function dispatch(): mixed
    {
        $request = AppRequest::fromGlobals();
        $copy = new AppRequest();
        $psr = ServerRequestFactory::createFromGlobals();
        $plain = new NotARequest();
        $named = ServerRequestFactory::fromArray([]);

        return [$request, $copy, $psr, $plain, $named];
    }
}

class ServerRequestFactory
{
    public static function createFromGlobals(): self
    {
        return new self();
    }

    public static function fromArray(array $data): self
    {
        return new self();
    }
}

class NotARequest
{
}
