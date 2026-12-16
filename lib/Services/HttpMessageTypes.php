<?php

namespace PHPNomad\PhpstanRules\Services;

use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Answers questions about PHPNomad's Request and Response types.
 *
 * In a long-running runtime the platform binds Request and Response to objects
 * that pass every call through to the request in progress. Code that depends
 * on the interfaces keeps working. Code that builds its own request, keeps one
 * from boot, or checks for a concrete class does not.
 */
final class HttpMessageTypes
{
    public const REQUEST = 'PHPNomad\Http\Interfaces\Request';
    public const RESPONSE = 'PHPNomad\Http\Interfaces\Response';

    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    /**
     * Whether the class is a Request or Response implementation, or one of
     * the two interfaces.
     */
    public function isMessageClass(ClassReflection $reflection): bool
    {
        return $this->isRequestClass($reflection) || $this->isResponseClass($reflection);
    }

    public function isRequestClass(ClassReflection $reflection): bool
    {
        return $reflection->getName() === self::REQUEST || $reflection->implementsInterface(self::REQUEST);
    }

    public function isResponseClass(ClassReflection $reflection): bool
    {
        return $reflection->getName() === self::RESPONSE || $reflection->implementsInterface(self::RESPONSE);
    }

    /**
     * Whether the name is a concrete class (not an interface) that implements
     * Request or Response.
     */
    public function isConcreteMessageClass(string $className): bool
    {
        if (!$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        $reflection = $this->reflectionProvider->getClass($className);

        return !$reflection->isInterface() && $this->isMessageClass($reflection);
    }

    public function isRequestImplementation(string $className): bool
    {
        if (!$this->reflectionProvider->hasClass($className)) {
            return false;
        }

        $reflection = $this->reflectionProvider->getClass($className);

        return !$reflection->isInterface() && $this->isRequestClass($reflection);
    }

    /**
     * "Request" or "Response" when the type is one of them or a subtype,
     * null otherwise.
     */
    public function messageKind(Type $type): ?string
    {
        $type = TypeCombinator::removeNull($type);
        if (!$type->isObject()->yes()) {
            return null;
        }

        if ((new ObjectType(self::REQUEST))->isSuperTypeOf($type)->yes()) {
            return 'Request';
        }

        if ((new ObjectType(self::RESPONSE))->isSuperTypeOf($type)->yes()) {
            return 'Response';
        }

        return null;
    }
}
