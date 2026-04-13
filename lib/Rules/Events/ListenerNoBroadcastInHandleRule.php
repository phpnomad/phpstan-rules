<?php

namespace PHPNomad\PhpstanRules\Rules\Events;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
class ListenerNoBroadcastInHandleRule implements Rule
{
    private const EVENT_STRATEGY = 'PHPNomad\Events\Interfaces\EventStrategy';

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

        if ($node->name->toString() !== 'broadcast') {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $eventStrategyType = new ObjectType(self::EVENT_STRATEGY);

        if (!$eventStrategyType->isSuperTypeOf($callerType)->yes()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) !== ClassType::Listener) {
            return [];
        }

        $function = $scope->getFunction();
        if (!$function instanceof MethodReflection) {
            return [];
        }

        if ($function->getName() !== 'handle') {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Listeners must not broadcast events from within their handle() method to avoid infinite loops.'
            )
                ->identifier('phpnomad.listener.broadcastInHandle')
                ->build(),
        ];
    }
}
