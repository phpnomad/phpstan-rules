<?php

namespace PHPNomad\PhpstanRules\Rules\General;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<StaticCall>
 */
class NoSingletonInBusinessRule implements Rule
{
    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->toString() !== 'instance') {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) === ClassType::Facade) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Avoid using ::instance() singleton pattern in business logic. Use dependency injection instead.'
            )
                ->identifier('phpnomad.general.singletonInBusiness')
                ->build(),
        ];
    }
}
