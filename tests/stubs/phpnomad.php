<?php

namespace PHPNomad\Datastore\Interfaces {
    interface DataModel
    {
    }

    interface Datastore
    {
    }

    interface ModelAdapter
    {
        /** @param array<string, mixed> $array */
        public function toModel(array $array): DataModel;

        /** @return array<string, mixed> */
        public function toArray(DataModel $model): array;
    }
}

namespace PHPNomad\Events\Interfaces {
    interface Event
    {
        public static function getId(): string;
    }

    interface CanHandle
    {
        public function handle(Event $event): void;
    }

    interface HasListeners
    {
        public function getListeners(): array;
    }

    interface HasEventBindings
    {
        public function getEventBindings(): array;
    }

    interface EventStrategy
    {
        public function broadcast(Event $event): void;

        public function attach(string $event, callable $action, ?int $priority = null): void;
    }
}

namespace PHPNomad\Console\Interfaces {
    interface Input
    {
    }

    interface Command
    {
        public function getSignature(): string;

        public function getDescription(): string;

        public function handle(Input $input): int;
    }

    interface HasCommands
    {
        public function getCommands(): array;
    }
}

namespace PHPNomad\Tasks\Interfaces {
    interface Task
    {
        public static function getId(): string;

        public function toPayload(): array;

        public static function fromPayload(array $payload): static;
    }

    interface CanHandleTask
    {
        public function handle(Task $task): void;
    }

    interface HasTaskHandlers
    {
        public function getTaskHandlers(): array;
    }

    interface TaskStrategy
    {
        public function dispatch(Task $task): void;

        public function attach(string $task, callable $action, ?int $priority = null): void;
    }
}

namespace PHPNomad\Mutator\Interfaces {
    interface MutationAdapter
    {
    }
}

namespace PHPNomad\Loader\Interfaces {
    interface HasClassDefinitions
    {
        public function getClassDefinitions(): array;
    }

    interface Loadable
    {
        public function load(): void;
    }
}

namespace PHPNomad\Di\Interfaces {
    interface InstanceProvider
    {
        public function get(string $abstract): object;
    }

    interface CanSetContainer
    {
        public function setContainer(InstanceProvider $container): mixed;
    }

    interface CanReset
    {
        public function reset(): void;
    }
}

namespace PHPNomad\Di\Traits {
    use PHPNomad\Di\Interfaces\InstanceProvider;

    trait HasSettableContainer
    {
        protected InstanceProvider $container;

        public function setContainer(InstanceProvider $container): static
        {
            $this->container = $container;
            return $this;
        }
    }
}

namespace PHPNomad\Facade\Abstracts {
    use PHPNomad\Di\Interfaces\CanSetContainer;
    use PHPNomad\Di\Traits\HasSettableContainer;

    abstract class Facade implements CanSetContainer
    {
        use HasSettableContainer;

        abstract protected function abstractInstance(): string;
    }
}

namespace PHPNomad\Rest\Interfaces {
    interface Controller
    {
    }

    interface HasControllers
    {
        public function getControllers(): array;
    }
}

namespace PHPNomad\Singleton\Traits {
    trait WithInstance
    {
        /** @var static|null */
        protected static $instance;

        public static function instance(): static
        {
            if (!isset(static::$instance)) {
                static::$instance = new static();
            }

            return static::$instance;
        }
    }
}

namespace PHPNomad\Cache\Interfaces {
    interface CacheStrategy
    {
        public function get(string $key): mixed;

        public function set(string $key, mixed $value, ?int $ttl): void;

        public function delete(string $key): void;

        public function exists(string $key): bool;

        public function clear(): void;
    }

    interface HasCacheKey
    {
        /** @param array<string, mixed> $context */
        public function getCacheKey(array $context): string;
    }
}

namespace PHPNomad\Cache\Exceptions {
    class CachedItemNotFoundException extends \Exception
    {
    }
}

namespace PHPNomad\Database\Interfaces {
    interface QueryBuilder
    {
        public function select(string $field, string ...$fields): static;

        public function build(): string;
    }

    interface ClauseBuilder
    {
        /** @param mixed $values */
        public function where(string $field, string $operator, ...$values): static;

        public function build(): string;
    }

    interface QueryStrategy
    {
        /** @return array<int, array<string, mixed>> */
        public function query(QueryBuilder $builder): array;
    }
}

namespace PHPNomad\Database\Abstracts {
    abstract class Table
    {
    }
}

namespace PHPNomad\Http\Interfaces {
    interface Request
    {
        /** @return mixed */
        public function getParam(string $name): mixed;
    }

    interface Response
    {
        public function setStatus(int $code): static;

        public function setError(string $message, int $code = 400): static;

        /** @param mixed $data */
        public function setJson(mixed $data): static;

        public function setBody(string $body): static;
    }
}

namespace PHPNomad\Loader\Traits {
    trait CanLoadInitializers
    {
    }
}
