<?php

namespace Novatorius\Fixture\Contacts\Core\Services;

use Novatorius\Fixture\Contacts\Core\Models\Contact;
use PHPNomad\Events\Interfaces\Event;

class CleanCore
{
    public function touch(Contact $contact, Event $event): Contact
    {
        return $contact;
    }
}
