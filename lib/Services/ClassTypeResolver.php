<?php

namespace PHPNomad\PhpstanRules\Services;

use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPStan\Reflection\ClassReflection;

class ClassTypeResolver
{
    /** @var array<string, ClassType> */
    private const INTERFACE_MAP = [
        'PHPNomad\Datastore\Interfaces\DataModel' => ClassType::Model,
        'PHPNomad\Events\Interfaces\Event' => ClassType::Event,
        'PHPNomad\Events\Interfaces\CanHandle' => ClassType::Listener,
        'PHPNomad\Console\Interfaces\Command' => ClassType::Command,
        'PHPNomad\Rest\Interfaces\Controller' => ClassType::Controller,
        'PHPNomad\Tasks\Interfaces\Task' => ClassType::Task,
        'PHPNomad\Tasks\Interfaces\CanHandleTask' => ClassType::TaskHandler,
        'PHPNomad\Mutator\Interfaces\MutationAdapter' => ClassType::Adapter,
        'PHPNomad\Datastore\Interfaces\Datastore' => ClassType::Datastore,
    ];

    /** @var array<string, ClassType> */
    private const PARENT_MAP = [
        'PHPNomad\Facade\Abstracts\Facade' => ClassType::Facade,
        'PHPNomad\Database\Abstracts\Table' => ClassType::Datastore,
    ];

    /** @var list<string> */
    private const INITIALIZER_INTERFACES = [
        'PHPNomad\Loader\Interfaces\HasClassDefinitions',
        'PHPNomad\Rest\Interfaces\HasControllers',
        'PHPNomad\Events\Interfaces\HasListeners',
        'PHPNomad\Events\Interfaces\HasEventBindings',
        'PHPNomad\Console\Interfaces\HasCommands',
        'PHPNomad\Tasks\Interfaces\HasTaskHandlers',
        'PHPNomad\Loader\Interfaces\Loadable',
    ];

    public function resolve(ClassReflection $reflection): ClassType
    {
        foreach (self::INTERFACE_MAP as $interface => $type) {
            if ($reflection->implementsInterface($interface)) {
                return $type;
            }
        }

        $parent = $reflection->getParentClass();
        while ($parent !== null) {
            $parentName = (string) $parent->getName();
            if (array_key_exists($parentName, self::PARENT_MAP)) {
                return self::PARENT_MAP[$parentName];
            }
            $parent = $parent->getParentClass();
        }

        foreach (self::INITIALIZER_INTERFACES as $interface) {
            if ($reflection->implementsInterface($interface)) {
                return ClassType::Initializer;
            }
        }

        return ClassType::Unknown;
    }

    public function isInitializer(ClassReflection $reflection): bool
    {
        foreach (self::INITIALIZER_INTERFACES as $interface) {
            if ($reflection->implementsInterface($interface)) {
                return true;
            }
        }

        return false;
    }
}
