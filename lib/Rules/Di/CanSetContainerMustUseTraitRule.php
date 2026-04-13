<?php

namespace PHPNomad\PhpstanRules\Rules\Di;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class CanSetContainerMustUseTraitRule implements Rule
{
    private const CAN_SET_CONTAINER = 'PHPNomad\Di\Interfaces\CanSetContainer';
    private const HAS_SETTABLE_CONTAINER = 'PHPNomad\Di\Traits\HasSettableContainer';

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

        if (!$classReflection->implementsInterface(self::CAN_SET_CONTAINER)) {
            return [];
        }

        foreach ($classReflection->getTraits(true) as $trait) {
            if ((string) $trait->getName() === self::HAS_SETTABLE_CONTAINER) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(
                'Classes implementing CanSetContainer must use the HasSettableContainer trait.'
            )
                ->identifier('phpnomad.di.missingTrait')
                ->build(),
        ];
    }
}
