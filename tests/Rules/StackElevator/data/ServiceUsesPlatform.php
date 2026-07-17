<?php

namespace Novatorius\Fixture\Contacts\Service;

use Novatorius\Fixture\Contacts\Platform\WordPressContactAdapter;

class ServiceUsesPlatform
{
    public function sync(): void
    {
        WordPressContactAdapter::register();
        new \Novatorius\Fixture\WordPress\OptionStore();
    }
}
