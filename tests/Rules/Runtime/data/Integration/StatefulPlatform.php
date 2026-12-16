<?php

namespace Fixture\Runtime\Integration;

use PHPNomad\Http\Interfaces\Response;

class StatefulPlatform
{
    private int $handled = 0;

    public function __construct(private Response $response)
    {
    }

    public function handle(): void
    {
        $this->handled++;
        register_shutdown_function(static function (): void {
        });

        if ($this->response instanceof \Fixture\Runtime\Http\AppResponse) {
            exit(0);
        }

        $request = \Fixture\Runtime\Http\AppRequest::fromGlobals();
        $other = new \Fixture\Runtime\Http\AppRequest();
    }
}
