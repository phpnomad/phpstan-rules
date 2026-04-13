<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Controllers\data;

use PHPNomad\Rest\Interfaces\Controller;
use PHPNomad\Http\Interfaces\Request;
use PHPNomad\Http\Interfaces\Response;

class ControllerWithoutStatus implements Controller
{
    public function __construct(private Response $response)
    {
    }

    public function getResponse(Request $request): Response
    {
        return $this->response->setJson(['data' => 'value']);
    }
}
