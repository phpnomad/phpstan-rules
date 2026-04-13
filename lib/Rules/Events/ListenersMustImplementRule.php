<?php

namespace PHPNomad\PhpstanRules\Rules\Events;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class ListenersMustImplementRule implements Rule
{
    private const CAN_HANDLE_INTERFACE = 'PHPNomad\Events\Interfaces\CanHandle';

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

        if (!$this->looksLikeListener($classReflection->getName())) {
            return [];
        }

        if ($classReflection->implementsInterface(self::CAN_HANDLE_INTERFACE)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Listener classes must implement PHPNomad\Events\Interfaces\CanHandle.'
            )
                ->identifier('phpnomad.listener.notImplementing')
                ->build(),
        ];
    }

    private function looksLikeListener(string $className): bool
    {
        $shortName = substr($className, strrpos($className, '\\') + 1);

        if (str_contains($shortName, 'Listener')) {
            return true;
        }

        if (str_contains($className, '\Listeners\\')) {
            return true;
        }

        return false;
    }
}
