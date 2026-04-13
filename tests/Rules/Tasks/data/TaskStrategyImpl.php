<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Tasks\data;

use PHPNomad\Tasks\Interfaces\CanHandleTask;
use PHPNomad\Tasks\Interfaces\Task;
use PHPNomad\Tasks\Interfaces\TaskStrategy;

class SimpleTaskStrategy implements TaskStrategy
{
    /** @var array<string, CanHandleTask> */
    private array $handlers = [];

    public function dispatch(Task $task): void
    {
        $id = $task::getId();
        if (isset($this->handlers[$id])) {
            $this->handlers[$id]->handle($task);
        }
    }
}
