<?php

namespace Fixture\Runtime\Lifecycle;

class DeferredWork
{
    public function defer(callable $work): void
    {
        register_shutdown_function($work);
    }

    public function flush(): void
    {
        if (function_exists('fastcgi_finish_request')) {
            \fastcgi_finish_request();
        }
        strlen('fine');
    }
}
