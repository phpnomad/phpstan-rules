<?php

namespace PHPNomad\PhpstanRules\Rules\Facades;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class FacadesMustHaveAbstractInstanceRule implements Rule
{
    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();
        $originalNode = $node->getOriginalNode();
        if (!$originalNode instanceof Class_) {
            return [];
        }

        if ($classReflection->isAbstract()) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) !== ClassType::Facade) {
            return [];
        }

        if ($classReflection->hasMethod('abstractInstance')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Facade classes must implement the abstractInstance() method.'
            )
                ->identifier('phpnomad.facade.noAbstractInstance')
                ->build(),
        ];
    }
}
