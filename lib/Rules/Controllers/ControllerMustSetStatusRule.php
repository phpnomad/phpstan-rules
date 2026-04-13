<?php

namespace PHPNomad\PhpstanRules\Rules\Controllers;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassMethod>
 */
class ControllerMustSetStatusRule implements Rule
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
        if ($node->name->toString() !== 'getResponse') {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) !== ClassType::Controller) {
            return [];
        }

        if ($node->stmts === null) {
            return [];
        }

        $nodeFinder = new NodeFinder();
        $methodCalls = $nodeFinder->findInstanceOf($node->stmts, MethodCall::class);

        foreach ($methodCalls as $call) {
            if ($call->name instanceof Identifier) {
                $name = $call->name->toString();
                if ($name === 'setStatus' || $name === 'setError') {
                    return [];
                }
            }
        }

        return [
            RuleErrorBuilder::message(
                'Controller getResponse() must explicitly set an HTTP status code via setStatus() or setError().'
            )
                ->identifier('phpnomad.controller.noStatus')
                ->build(),
        ];
    }
}
