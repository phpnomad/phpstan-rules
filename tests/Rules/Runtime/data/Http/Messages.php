<?php

namespace Fixture\Runtime\Http;

use PHPNomad\Http\Interfaces\Request;
use PHPNomad\Http\Interfaces\Response;

final class AppRequest implements Request
{
    private array $params = [];

    public static function fromGlobals(): static
    {
        $request = new static();
        $request->params = [];

        return $request;
    }

    public function getParam(string $name): mixed
    {
        return $this->params[$name] ?? null;
    }
}

class AppResponse implements Response
{
    private int $status = 200;

    public function setStatus(int $code): static
    {
        $this->status = $code;

        return $this;
    }

    public function setError(string $message, int $code = 400): static
    {
        return $this->setStatus($code);
    }

    public function setJson(mixed $data): static
    {
        return $this;
    }

    public function setBody(string $body): static
    {
        return $this;
    }

    public function copyFrom(AppResponse $other): static
    {
        if ($other instanceof AppResponse) {
            $this->status = 200;
        }

        return $this;
    }
}
