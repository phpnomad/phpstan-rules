<?php

namespace PHPNomad\PhpstanRules\Enums;

enum ClassType: string
{
    case Model = 'model';
    case Controller = 'controller';
    case Event = 'event';
    case Listener = 'listener';
    case Initializer = 'initializer';
    case Facade = 'facade';
    case Datastore = 'datastore';
    case DatabaseHandler = 'database_handler';
    case Command = 'command';
    case Task = 'task';
    case TaskHandler = 'task_handler';
    case Adapter = 'adapter';
    case Unknown = 'unknown';
}
