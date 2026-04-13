<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Tasks\data;

use PHPNomad\Tasks\Interfaces\CanHandleTask;
use PHPNomad\Tasks\Interfaces\Task;

class TaskRunner
{
    public function __construct(private CanHandleTask $handler)
    {
    }

    public function run(Task $task): void
    {
        $this->handler->handle($task);
    }
}
