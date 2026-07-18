<?php

namespace Novatorius\Fixture\Contacts\Core\Services;

use Novatorius\Fixture\Contacts\Service\ContactService;
use Novatorius\Fixture\Contacts\Core\Models\Contact;

class CoreUsesService
{
    private ContactService $service;

    public function __construct(
        ContactService $service
    ) {
        $this->service = $service;
    }

    public function make(): Contact
    {
        $formatter = new \Novatorius\Fixture\Contacts\Service\Helpers\Formatter();
        ContactService::warm();

        return new Contact();
    }
}
