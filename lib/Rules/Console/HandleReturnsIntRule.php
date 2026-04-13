<?php

namespace PHPNomad\PhpstanRules\Rules\Console;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassMethod>
 */
class HandleReturnsIntRule implements Rule
{
    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->name->toString() !== 'handle') {
            return [];
        }

        $reflection = $scope->getClassReflection();
        if ($reflection === null) {
            return [];
        }

        if ($this->resolver->resolve($reflection) !== ClassType::Command) {
            return [];
        }

        $returnType = $node->getReturnType();
        if ($returnType instanceof Node\Identifier && $returnType->toString() === 'int') {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Command handle() method must declare an int return type.'
            )
                ->identifier('phpnomad.command.handleReturnType')
                ->build(),
        ];
    }
}
