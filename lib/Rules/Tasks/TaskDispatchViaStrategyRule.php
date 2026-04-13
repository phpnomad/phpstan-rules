<?php

namespace PHPNomad\PhpstanRules\Rules\Tasks;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
class TaskDispatchViaStrategyRule implements Rule
{
    private const CAN_HANDLE_TASK = 'PHPNomad\Tasks\Interfaces\CanHandleTask';
    private const TASK_STRATEGY = 'PHPNomad\Tasks\Interfaces\TaskStrategy';
    private const CAN_LOAD_INITIALIZERS = 'PHPNomad\Loader\Traits\CanLoadInitializers';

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

        if ($node->name->toString() !== 'handle') {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $canHandleTaskType = new ObjectType(self::CAN_HANDLE_TASK);

        if (!$canHandleTaskType->isSuperTypeOf($callerType)->yes()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if ($this->resolver->isInitializer($classReflection)) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) === ClassType::TaskHandler) {
            return [];
        }

        if ($classReflection->implementsInterface(self::TASK_STRATEGY)) {
            return [];
        }

        foreach ($classReflection->getTraits(true) as $trait) {
            if ((string) $trait->getName() === self::CAN_LOAD_INITIALIZERS) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(
                'Dispatch tasks via TaskStrategy::dispatch() instead of calling handle() directly.'
            )
                ->identifier('phpnomad.task.directHandle')
                ->build(),
        ];
    }
}
