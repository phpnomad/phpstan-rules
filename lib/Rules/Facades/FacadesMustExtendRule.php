<?php

namespace PHPNomad\PhpstanRules\Rules\Facades;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class FacadesMustExtendRule implements Rule
{
    private const FACADE_ABSTRACT = 'PHPNomad\Facade\Abstracts\Facade';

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

        if (!$this->looksLikeFacade($classReflection->getName())) {
            return [];
        }

        $parent = $classReflection->getParentClass();
        while ($parent !== null) {
            if ((string) $parent->getName() === self::FACADE_ABSTRACT) {
                return [];
            }
            $parent = $parent->getParentClass();
        }

        return [
            RuleErrorBuilder::message(
                'Facade classes must extend PHPNomad\Facade\Abstracts\Facade.'
            )
                ->identifier('phpnomad.facade.notExtending')
                ->build(),
        ];
    }

    private function looksLikeFacade(string $className): bool
    {
        $shortName = substr($className, strrpos($className, '\\') + 1);

        if (str_ends_with($shortName, 'Facade')) {
            return true;
        }

        if (str_contains($className, '\Facades\\')) {
            return true;
        }

        return false;
    }
}
