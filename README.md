# PHPNomad PHPStan Rules

Custom [PHPStan](https://phpstan.org/) rules that enforce [PHPNomad](https://github.com/phpnomad) framework conventions.

These rules catch architectural anti-patterns at static analysis time, including models with inline serialization, service locator usage, raw SQL, singleton abuse, missing interface implementations, database scope violations, cache misuse, and more.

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

### Adapters

| Identifier | Description |
|---|---|
| `phpnomad.adapter.notImplementing` | Classes named `*Adapter` or in `Adapters` namespaces must implement `ModelAdapter`. Exempts `MutationAdapter` implementations. |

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
| `phpnomad.di.missingTrait` | Classes implementing `CanSetContainer` must use the `HasSettableContainer` trait. |

### Initializers

| Identifier | Description |
|---|---|
| `phpnomad.initializer.useInterface` | Initializers should use `Has*` interfaces (e.g., `HasListeners`, `HasTaskHandlers`) instead of manually calling registration methods like `EventStrategy::attach()`. |

### Facades

| Identifier | Description |
|---|---|
| `phpnomad.facade.notExtending` | Classes in `Facades` namespaces or named `*Facade` must extend `PHPNomad\Facade\Abstracts\Facade`. |
| `phpnomad.facade.noAbstractInstance` | Concrete Facade subclasses must implement `abstractInstance()`. |

### Database

| Identifier | Description |
|---|---|
| `phpnomad.database.rawSql` | Raw SQL strings (`SELECT ... FROM`, `INSERT INTO`, etc.) must not appear in code. Use PHPNomad datastore patterns. |
| `phpnomad.database.scope` | `QueryBuilder`, `ClauseBuilder`, and `QueryStrategy` must only be used inside Datastore classes. |
| `phpnomad.database.concreteTableHint` | Constructor parameters should type-hint the `Datastore` interface, not concrete `Table` subclasses. |

### Controllers

| Identifier | Description |
|---|---|
| `phpnomad.controller.noStatus` | Controller `getResponse()` must explicitly set an HTTP status code via `setStatus()` or `setError()`. |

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
| `phpnomad.task.directHandle` | Task handlers must be dispatched via `TaskStrategy::dispatch()`, not by calling `handle()` directly. |

### Cache

| Identifier | Description |
|---|---|
| `phpnomad.cache.directStrategy` | Business classes should not inject `CacheStrategy` directly. Use `CacheableService` or a Facade. |
| `phpnomad.cache.uncaughtException` | `CacheStrategy::get()` throws `CachedItemNotFoundException`. Ensure the call is wrapped in a try/catch. |
| `phpnomad.cache.hardcodedTtl` | Do not hardcode TTL values as integer literals. Use a `CachePolicy` or configuration constant. |
| `phpnomad.cache.stringConcatKey` | Use the `HasCacheKey` interface for cache key generation instead of string concatenation. |

### General

| Identifier | Description |
|---|---|
| `phpnomad.general.singletonInBusiness` | `::instance()` singleton calls must not be used outside of Facade classes. Use dependency injection. |
| `phpnomad.general.globalKeyword` | The `global` keyword must not be used outside the platform layer. Use dependency injection. |

### Runtime state (long-running runtimes)

A PHPNomad app can run in php-fpm, in WordPress, or in a long-running worker such as FrankenPHP worker
mode. In a worker, the process lives for thousands of requests. PHPNomad's container builds each object
once and keeps it for the life of the process. Anything that belongs to one request must not hide in
static or global state, because the next request would read it.

Per-request state belongs in an object the container manages. That object implements the `CanReset`
contract from `phpnomad/di` 2.1, and the platform layer calls `Resetter::reset()` between requests so
the object clears itself. These rules find the state that skips this path, and the request handling
that only works when each request gets a fresh process.

| Identifier | Description |
|---|---|
| `phpnomad.runtime.mutableStaticProperty` | A static property is written outside its declaration (assignment, array append, `++`, `unset`, or a by-reference argument). |
| `phpnomad.runtime.staticVariable` | A `static` variable inside a function or method. |
| `phpnomad.runtime.superglobal` | A read or write of `$_SERVER`, `$_GET`, `$_POST`, `$_COOKIE`, `$_FILES`, `$_REQUEST`, or `$_SESSION` outside the platform layer. |
| `phpnomad.runtime.globalsArray` | A read or write of `$GLOBALS` outside the platform layer. |
| `phpnomad.general.globalKeyword` | The `global` keyword. This is the existing rule. It now honors the same exemptions as the runtime rules. |
| `phpnomad.runtime.unresettableState` | A class the container keeps writes one of its own properties outside the constructor and does not implement `CanReset`. |
| `phpnomad.runtime.exit` | `exit` or `die` inside a class outside the platform layer. |
| `phpnomad.runtime.requestFromGlobals` | A call to `::fromGlobals()` or `::createFromGlobals()` outside the platform layer. |
| `phpnomad.runtime.newRequest` | `new` of a class that implements the PHPNomad `Request` interface, outside the platform layer. |
| `phpnomad.runtime.capturedHttpMessage` | A class the container keeps stores the `Request` or `Response` it received in its constructor. |
| `phpnomad.runtime.concreteHttpMessage` | A parameter type, property type, or `instanceof` names a concrete `Request` or `Response` class instead of the interface. |
| `phpnomad.runtime.lifecycleFunction` | A call to a function that acts on the PHP process, such as `register_shutdown_function()` or `fastcgi_finish_request()`, outside the platform layer. |

What passes:

- Constants, and `static` properties that no code writes to after their declaration.
- `static` closures and `static fn`, which are not static variables.
- The `WithInstance` trait from `phpnomad/singleton` (its `$instance` property).
- A static property on a PHPNomad facade (`Facade` subclass or `CanSetContainer` class) named `$instance` or
  `$container`.
- Any static property typed as the container (`InstanceProvider` or `Psr\Container\ContainerInterface`).

The mutable static property rule looks at the whole code base. It reports the declaration, and the tip
names the first write it found. A write in a different class counts. A property declared in a trait is
checked per using class.

#### State on long-lived services

`phpnomad.runtime.unresettableState` catches the slip that static rules cannot see: a per-request memo
kept as an ordinary array on a service. The container builds the service once, so in a worker the memo
fills up across requests and hands one request's answer to the next.

The rule reports a property when all of these hold:

- Code outside the setup methods (`__construct`, `__clone`, `__wakeup`, `__unserialize`, `__set_state`,
  `setContainer`) writes it. Assignments, `??=`, `++`, array appends, `unset`, and by-reference
  arguments all count. Writes in a trait count against each class that uses it, and writes in an
  abstract class count against its concrete subclasses.
- The class does not implement `PHPNomad\Di\Interfaces\CanReset`.
- Nothing outside container wiring builds the class with `new`. A class that ordinary code builds lives
  for one call, so its state goes away with it. A `new` inside an initializer, a composition root, or a
  closure passed to a container `bind*()` call is wiring, so it does not count.
- The class is not an initializer, a composition root, a registry, an exempt type, or platform code.

It skips `static` and `readonly` properties, properties typed as the container, and any property that a
`finally` block puts back, because that value cannot outlive the call.

Some state is meant to live for the whole process, such as a bounded cache of a value that is the same
for every request, or a warn-once flag. Keep it and say why, on the line the rule reports:

```php
// @phpstan-ignore phpnomad.runtime.unresettableState (the schema is the same for every request)
$this->schema ??= $this->loader->load();
```

#### Request handling in a worker

The other new rules catch request handling that worked only because php-fpm starts a fresh process for
each request.

- `exit` and `die` stop the worker, not the request. Return a `Response` instead.
- `Request::fromGlobals()` and `new Request()` read PHP's globals, which a worker does not refill for each
  request. Inject `PHPNomad\Http\Interfaces\Request`, which the platform binds per request.
- A worker platform binds `Request` and `Response` to pass-through objects that follow the request in
  progress. A service the container builds during boot can receive the boot-time object instead and keep
  it, so `capturedHttpMessage` reports any kept `Request` or `Response`. Controllers are exempt, because
  routers build them when they first dispatch. So is a class that ordinary code builds with `new` for one
  request.
- A type or `instanceof` that names your concrete `Response` rejects the pass-through object, so
  `concreteHttpMessage` asks for the interface. Call `getResponse()` on the `Response` interface when you
  must reach the object underneath.
- `register_shutdown_function()` runs when the worker stops, not when the request ends. Queue the work
  in a `CanReset` service and let the platform run it after each response.

Code outside a class, such as a front controller or a CLI script, may call `exit`. The platform layer,
which owns the process, may do all of the above.

#### Fixing a finding

Move the state into a class and let the container build it. Implement `CanReset` so it clears itself:

```php
use PHPNomad\Di\Interfaces\CanReset;

final class RequestContext implements CanReset
{
    private array $attributes = [];

    public function set(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function reset(): void
    {
        $this->attributes = [];
    }
}
```

Inject `RequestContext` where you used the static property. Read the current request through the
PHPNomad `Request` interface instead of a superglobal.

#### Configuring exemptions

The platform layer owns the runtime, so it may use static and global state. By default these count as
platform code, which matches the Stack Elevator convention:

- Any namespace with an `Integration`, `Platform`, or `WordPress` segment.
- Any file whose path matches `*-integration/*`, which covers a `phpnomad/*-integration` package.

All settings are optional. Defaults are shown:

```neon
parameters:
    phpNomadRuntimeState:
        checkMutableStaticProperties: true
        checkStaticVariables: true
        checkRequestGlobals: true
        checkUnresettableState: true
        checkExit: true
        checkRequestConstruction: true   # requestFromGlobals and newRequest
        checkCapturedHttpMessages: true
        checkConcreteHttpMessages: true
        checkLifecycleFunctions: true
        platformNamespaces:        # fnmatch patterns, matched against "\Your\Namespace\"
            - '*\Integration\*'
            - '*\Platform\*'
            - '*\WordPress\*'
        platformPaths:             # fnmatch patterns, matched against the file path
            - '*-integration/*'
        exemptClasses: []          # class names or patterns, for example 'App\Legacy\*'
        containerTypes:            # property types that count as "the container"
            - PHPNomad\Di\Interfaces\InstanceProvider
            - Psr\Container\ContainerInterface
        exemptTypes:               # unresettableState skips these types and their subtypes
            - PHPNomad\Datastore\Interfaces\DataModel
            - PHPNomad\Events\Interfaces\Event
            - PHPNomad\Tasks\Interfaces\Task
            - PHPNomad\Console\Interfaces\Command
            - PHPNomad\Http\Interfaces\Request
            - PHPNomad\Http\Interfaces\Response
            - PHPNomad\Facade\Abstracts\Facade
            - Throwable
            - PHPNomad\Events\Interfaces\EventStrategy
            - PHPNomad\Events\Interfaces\ActionBindingStrategy
            - PHPNomad\Console\Interfaces\ConsoleStrategy
            - PHPNomad\Rest\Interfaces\RestStrategy
        compositionRoots:          # classes that wire the container, so their "new" calls are wiring
            - '*Application'
            - '*Bootstrapper'
        registryClasses:           # registries that boot fills and requests only read
            - '*Registry'
        lifecycleFunctions:
            - register_shutdown_function
            - fastcgi_finish_request
            - frankenphp_finish_request
            - frankenphp_handle_request
```

Setting a list replaces the default list, so repeat the defaults you still want. An exempt class skips
every runtime rule and the `global` keyword rule.

The strategies in `exemptTypes` hold registries that boot fills. If your own `RestStrategy` keeps
per-request state, such as the path of the request in progress, remove that type from the list or
implement `CanReset` on the strategy anyway.

The platform namespace patterns match a segment anywhere in the namespace. A domain module named
`Platform`, such as `App\Platform\Service\Storage`, counts as platform code and skips every runtime rule.
Narrow `platformNamespaces` to your real platform namespaces when that happens.

To run only these rules, ignore the auto-loaded extension and include the one file:

```neon
includes:
    - vendor/phpnomad/phpstan-rules/runtime-state.neon
```

#### Adopting with a baseline

An existing service will have findings on first run. Record them in a baseline, then block new ones:

```bash
vendor/bin/phpstan analyse --generate-baseline
```

Include the baseline file in `phpstan.neon`, then remove entries as you move each holder into a
container-managed `CanReset` object. Each identifier above can also be ignored on a single line with
`// @phpstan-ignore phpnomad.runtime.staticVariable`.

### Stack Elevator (layer purity)

Enforces the Stack Elevator doctrine (Novatorius coding standards KB:
`initiatives-nomadic-development-coding-standards-the-stack-elevator`): code is layered Core (pure business
concepts) → Service (implementation logic) → Platform (system integration), and dependencies only
point upward (Platform → Service → Core). Layers are marked by namespace segments; because a layer
name can also appear as a domain name (e.g. `Novatorius\Quartermaster\Platform\Core\...`), the
**last** matching segment in a namespace determines its layer.

| Identifier | Description |
|---|---|
| `phpnomad.stackElevator.coreDependsOnService` | Core-layer code must not import or reference Service-layer symbols. |
| `phpnomad.stackElevator.coreDependsOnPlatform` | Core-layer code must not import or reference Platform-layer symbols. |
| `phpnomad.stackElevator.coreDenylist` | Core-layer code must not reference denylisted third-party namespaces. |
| `phpnomad.stackElevator.serviceDependsOnPlatform` | Service-layer code must not import or reference Platform-layer symbols. |
| `phpnomad.stackElevator.serviceDenylist` | Service-layer code must not reference denylisted third-party namespaces. |

Checked references: `use` statements, extends/implements, trait uses, property/parameter/return
types, instantiations, static calls and constant fetches, `instanceof`, `catch` types, attributes,
and fully qualified function calls. Doc-block-only references are not checked.

#### Adopting layer purity on its own

The Stack Elevator rules live in a self-contained `stack-elevator.neon`. To enforce layer purity
*without* the rest of the convention ruleset (useful when first onboarding an existing codebase),
disable the auto-loaded extension for this package and include only the layer-purity file:

```json
"extra": {
    "phpstan/extension-installer": {
        "ignore": ["phpnomad/phpstan-rules"]
    }
}
```

```neon
includes:
    - vendor/phpnomad/phpstan-rules/stack-elevator.neon
```

The full `extension.neon` already includes `stack-elevator.neon`, so the default (all rules)
behavior is unchanged.

All settings are configurable via `phpstan.neon` (defaults shown):

```neon
parameters:
    phpNomadStackElevator:
        checkCoreLayer: true
        checkServiceLayer: true
        namespaceRoots:            # vendor roots the convention applies to
            - Novatorius
            - PHPNomad
        coreSegments: [Core]       # namespace segments marking each layer
        serviceSegments: [Service]
        platformSegments: [Platform, WordPress, Integration]
        excludeNamespaces: []      # grandfathered namespace prefixes ("*" wildcards allowed)
        coreDenylist: []           # third-party prefixes Core may never reference
        serviceDenylist: []        # third-party prefixes Service may never reference
```

Existing repos will have violations when first enabling these rules. Grandfather them with
`excludeNamespaces` (e.g. a composition root such as `Novatorius\Quartermaster\Service`, whose job
is to wire all layers together) or a PHPStan baseline, then shrink the list over time.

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
