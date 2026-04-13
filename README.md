# PHPNomad PHPStan Rules

Custom [PHPStan](https://phpstan.org/) rules that enforce [PHPNomad](https://github.com/phpnomad) framework conventions.

These rules catch architectural anti-patterns at static analysis time, including models with inline serialization, service locator usage, raw SQL, singleton abuse, and missing interface implementations.

## Installation

```bash
composer require --dev phpnomad/phpstan-rules
```

If you use [phpstan/extension-installer](https://github.com/phpstan/extension-installer), the rules activate automatically.

Otherwise, add to your `phpstan.neon`:

```neon
includes:
    - vendor/phpnomad/phpstan-rules/extension.neon
```

## Rules

### Models

| Identifier | Description |
|---|---|
| `phpnomad.model.notFinal` | Models implementing `DataModel` must be declared `final`. |
| `phpnomad.model.setter` | Models must not have setter methods (`set*`). Models are immutable. |
| `phpnomad.model.arrayMethod` | Models must not have `toArray()` or `fromArray()`. Use a separate adapter class. |

### Events

| Identifier | Description |
|---|---|
| `phpnomad.event.notImplementing` | Classes in `Events` namespaces or named `*Event` must implement `PHPNomad\Events\Interfaces\Event`. |
| `phpnomad.event.notFinal` | Event classes should be declared `final`. |
| `phpnomad.event.notReadonly` | Event properties and promoted constructor parameters should be `readonly`. |
| `phpnomad.listener.notImplementing` | Classes in `Listeners` namespaces or named `*Listener` must implement `CanHandle`. |

### DI / Container

| Identifier | Description |
|---|---|
| `phpnomad.di.serviceLocator` | `InstanceProvider::get()` must not be called inside business classes. Use constructor injection. Calls inside initializers and bootstrappers are allowed. |

### Facades

| Identifier | Description |
|---|---|
| `phpnomad.facade.notExtending` | Classes in `Facades` namespaces or named `*Facade` must extend `PHPNomad\Facade\Abstracts\Facade`. |
| `phpnomad.facade.noAbstractInstance` | Concrete Facade subclasses must implement `abstractInstance()`. |

### Database

| Identifier | Description |
|---|---|
| `phpnomad.database.rawSql` | Raw SQL strings (`SELECT ... FROM`, `INSERT INTO`, etc.) must not appear in code. Use PHPNomad datastore patterns. |

### Console

| Identifier | Description |
|---|---|
| `phpnomad.command.notImplementing` | Classes in `Commands` namespaces or named `*Command` must implement `PHPNomad\Console\Interfaces\Command`. |
| `phpnomad.command.handleReturnType` | Command `handle()` methods must declare an `int` return type. |

### Tasks

| Identifier | Description |
|---|---|
| `phpnomad.task.notImplementing` | Classes in `Tasks` namespaces or named `*Task` must implement `PHPNomad\Tasks\Interfaces\Task`. |
| `phpnomad.taskHandler.notImplementing` | Task handler classes must implement `PHPNomad\Tasks\Interfaces\CanHandleTask`. |

### General

| Identifier | Description |
|---|---|
| `phpnomad.general.singletonInBusiness` | `::instance()` singleton calls must not be used outside of Facade classes. Use dependency injection. |
| `phpnomad.general.globalKeyword` | The `global` keyword must not be used. Use dependency injection. |

## Suppressing Rules

Use PHPStan's built-in ignore syntax:

```php
// @phpstan-ignore phpnomad.model.notFinal
class User implements DataModel
{
    // ...
}
```

Or suppress in `phpstan.neon` via baseline:

```bash
vendor/bin/phpstan --generate-baseline
```

## Requirements

- PHP 8.2+
- PHPStan 2.0+

## License

MIT
