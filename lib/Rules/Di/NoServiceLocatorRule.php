<?php

namespace PHPNomad\PhpstanRules\Rules\Di;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
class NoServiceLocatorRule implements Rule
{
    private const INSTANCE_PROVIDER = 'PHPNomad\Di\Interfaces\InstanceProvider';
    private const HAS_BINDINGS = 'PHPNomad\Di\Interfaces\HasBindings';

    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->toString() !== 'get') {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $instanceProviderType = new ObjectType(self::INSTANCE_PROVIDER);
        $hasBindingsType = new ObjectType(self::HAS_BINDINGS);

        if (!$instanceProviderType->isSuperTypeOf($callerType)->yes()
            && !$hasBindingsType->isSuperTypeOf($callerType)->yes()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if ($this->resolver->isInitializer($classReflection)) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) === ClassType::Facade) {
            return [];
        }

        foreach ($classReflection->getTraits(true) as $trait) {
            if ((string) $trait->getName() === 'PHPNomad\Loader\Traits\CanLoadInitializers') {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(
                'Avoid using Container::get() as a service locator in business classes. Use constructor injection instead.'
            )
                ->identifier('phpnomad.di.serviceLocator')
                ->build(),
        ];
    }
}
