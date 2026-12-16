<?php

namespace Fixture\Runtime\Captured;

use Fixture\Runtime\Http\AppResponse;
use PHPNomad\Http\Interfaces\Request;
use PHPNomad\Http\Interfaces\Response;
use PHPNomad\Rest\Interfaces\Controller;

class BootStrategy
{
    public function __construct(
        private Response $response,
        private string $namespace = 'api'
    ) {
    }
}

class AssignedStrategy
{
    private ?Request $request;

    public function __construct(?Request $request, string $name)
    {
        $this->request = $request;
    }
}

class ConcreteCapture
{
    public function __construct(private AppResponse $response)
    {
    }
}

class ReadsButDoesNotKeep
{
    private int $status;

    public function __construct(Response $response)
    {
        $this->status = 200;
        $response->setStatus($this->status);
    }
}

class CapturingController implements Controller
{
    public function __construct(private Response $response)
    {
    }
}

class NoMessages
{
    public function __construct(private string $name)
    {
    }
}

class ResolverContext
{
    public function __construct(private Request $request)
    {
    }
}

class GraphQLEndpoint
{
    public function handle(Request $request): ResolverContext
    {
        return new ResolverContext($request);
    }
}
