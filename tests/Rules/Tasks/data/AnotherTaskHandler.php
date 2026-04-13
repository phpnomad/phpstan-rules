<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Tasks\data;

use PHPNomad\Tasks\Interfaces\CanHandleTask;
use PHPNomad\Tasks\Interfaces\Task;

class DelegatingHandler implements CanHandleTask
{
    public function __construct(private CanHandleTask $delegate)
    {
    }

    public function handle(Task $task): void
    {
        $this->delegate->handle($task);
    }
}
