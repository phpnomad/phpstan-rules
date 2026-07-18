<?php

namespace Novatorius\Fixture\Contacts\Service;

use Novatorius\Fixture\Contacts\Core\Models\Contact;
use Novatorius\Fixture\Contacts\Core\Services\Interfaces\ContactProvider;

class ServiceUsesCore implements ContactProvider
{
    public function find(): Contact
    {
        return new Contact();
    }
}
