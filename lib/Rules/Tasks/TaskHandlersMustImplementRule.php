<?php

namespace PHPNomad\PhpstanRules\Rules\Tasks;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class TaskHandlersMustImplementRule implements Rule
{
    private const HANDLER_INTERFACE = 'PHPNomad\Tasks\Interfaces\CanHandleTask';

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

        if (!$this->looksLikeTaskHandler($classReflection->getName())) {
            return [];
        }

        if ($classReflection->implementsInterface(self::HANDLER_INTERFACE)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Task handler classes must implement PHPNomad\Tasks\Interfaces\CanHandleTask.'
            )
                ->identifier('phpnomad.taskHandler.notImplementing')
                ->build(),
        ];
    }

    private function looksLikeTaskHandler(string $className): bool
    {
        $shortName = substr($className, strrpos($className, '\\') + 1);

        if (str_ends_with($shortName, 'TaskHandler') || str_ends_with($shortName, 'Handler')) {
            if (str_contains($className, '\Tasks\\')) {
                return true;
            }
        }

        return false;
    }
}
