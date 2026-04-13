<?php

namespace PHPNomad\PhpstanRules\Rules\Events;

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
class EventsMustBeFinalRule implements Rule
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

        if ($this->resolver->resolve($classReflection) !== ClassType::Event) {
            return [];
        }

        if ($originalNode->isFinal()) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Event classes should be declared final.')
                ->identifier('phpnomad.event.notFinal')
                ->build(),
        ];
    }
}
