<?php

namespace Fixture\Runtime\State;

use PHPNomad\Datastore\Interfaces\DataModel;
use PHPNomad\Di\Interfaces\CanReset;
use PHPNomad\Di\Interfaces\InstanceProvider;
use PHPNomad\Loader\Interfaces\HasClassDefinitions;

class MemoService
{
    private array $memo = [];

    public function get(string $key): string
    {
        return $this->memo[$key] ??= strtoupper($key);
    }
}

class ResettableMemo implements CanReset
{
    private array $memo = [];

    public function get(string $key): string
    {
        return $this->memo[$key] ??= strtoupper($key);
    }

    public function reset(): void
    {
        $this->memo = [];
    }
}

class ConfiguredService
{
    private array $options;

    public function __construct(array $options = [])
    {
        $this->options = $options;
        $this->options['ready'] = true;
    }

    public function option(string $key): mixed
    {
        return $this->options[$key] ?? null;
    }
}

class ReadonlyService
{
    public function __construct(private readonly string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }
}

class PerCallTally
{
    private int $total = 0;

    public function add(int $amount): void
    {
        $this->total += $amount;
    }
}

class TallyUser
{
    public function sum(array $amounts): PerCallTally
    {
        $tally = new PerCallTally();
        foreach ($amounts as $amount) {
            $tally->add($amount);
        }

        return $tally;
    }
}

class FactoryBuilt
{
    private ?string $current = null;

    public function remember(string $value): void
    {
        $this->current = $value;
    }
}

class FixtureWiring
{
    public function wire(Binder $container): void
    {
        $container->bindFactory(FactoryBuilt::class, fn() => new FactoryBuilt());
    }
}

class Binder
{
    public function bindFactory(string $abstract, callable $factory): void
    {
    }
}

class RootBuilt
{
    private array $seen = [];

    public function see(string $id): void
    {
        $this->seen[] = $id;
    }
}

class FixtureApplication
{
    private ?RootBuilt $root = null;

    public function boot(): void
    {
        $this->root = new RootBuilt();
    }
}

final class StateModel implements DataModel
{
    private array $changes = [];

    public function change(string $field): void
    {
        $this->changes[] = $field;
    }
}

class StateException extends \RuntimeException
{
    private array $context = [];

    public function withContext(array $context): static
    {
        $this->context = $context;

        return $this;
    }
}

abstract class BaseCheck
{
    private array $seeded = [];

    public function seed(string $id): void
    {
        $this->seeded[$id] = true;
    }
}

class ConcreteCheck extends BaseCheck
{
}

abstract class PerCallBase
{
    protected array $rows = [];

    public function push(array $row): void
    {
        $this->rows[] = $row;
    }
}

class PerCallChild extends PerCallBase
{
}

class PerCallChildUser
{
    public function make(): PerCallChild
    {
        return new PerCallChild();
    }
}

trait CollectsItems
{
    private array $items = [];

    public function collect(string $item): void
    {
        $this->items[] = $item;
    }
}

class UsesCollectsItems
{
    use CollectsItems;
}

class ContainerAware
{
    private InstanceProvider $container;
    private ?InstanceProvider $fallback = null;

    public function setContainer(InstanceProvider $container): static
    {
        $this->container = $container;

        return $this;
    }

    public function useFallback(InstanceProvider $fallback): void
    {
        $this->fallback = $fallback;
    }
}

class CounterService
{
    private int $count = 0;
    private array $map = [];
    private array $list = [];

    public function hit(): void
    {
        $this->count++;
    }

    public function forget(string $key): void
    {
        unset($this->map[$key]);
        unset($this->map['other']);
    }

    public function order(): void
    {
        sort($this->list);
    }
}

class StateInitializer implements HasClassDefinitions
{
    private array $definitions = [];

    public function getClassDefinitions(): array
    {
        $this->definitions[MemoService::class] = MemoService::class;

        return $this->definitions;
    }
}

class StaticOnly
{
    private static array $registry = [];

    public static function names(): array
    {
        return array_keys(self::$registry);
    }
}

class BalancedDepth
{
    private int $depth = 0;
    private ?string $current = null;

    public function within(string $name, callable $work): mixed
    {
        $previous = $this->current;
        $this->current = $name;
        $this->depth++;

        try {
            return $work();
        } finally {
            $this->depth--;
            $this->current = $previous;
        }
    }
}

class HandlerRegistry
{
    private array $handlers = [];

    public function register(string $name, callable $handler): void
    {
        $this->handlers[$name] = $handler;
    }
}
