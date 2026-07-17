<?php

namespace Novatorius\Fixture\Contacts\Core;

use Novatorius\Fixture\Contacts\Platform\WordPressContactAdapter;
use Novatorius\Fixture\WordPress\OptionStore;

class CoreUsesPlatform
{
    public function store(): void
    {
        $store = new OptionStore();
        WordPressContactAdapter::register();
        \Novatorius\Fixture\Integration\Stripe\Client::boot();
    }
}
