<?php

namespace Novatorius\Fixture\Platform\Core\Handlers;

use Novatorius\Fixture\Platform\Core\Models\Job;
use Novatorius\Fixture\Platform\Actions\SendEmail;

class PlatformDomainCore
{
    public function handle(Job $job): void
    {
        SendEmail::dispatch($job);
    }
}
