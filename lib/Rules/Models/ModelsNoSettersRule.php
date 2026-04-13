<?php

namespace PHPNomad\PhpstanRules\Rules\Models;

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
class ModelsNoSettersRule implements Rule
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
        $reflection = $scope->getClassReflection();
        if ($reflection === null) {
            return [];
        }

        if ($this->resolver->resolve($reflection) !== ClassType::Model) {
            return [];
        }

        $methodName = $node->name->toString();
        if (preg_match('/^set[A-Z]/', $methodName)) {
            return [
                RuleErrorBuilder::message(
                    sprintf('Models must not have setter methods. Found "%s".', $methodName)
                )
                    ->identifier('phpnomad.model.setter')
                    ->build(),
            ];
        }

        return [];
    }
}
