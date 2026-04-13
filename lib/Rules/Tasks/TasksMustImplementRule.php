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
class TasksMustImplementRule implements Rule
{
    private const TASK_INTERFACE = 'PHPNomad\Tasks\Interfaces\Task';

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

        if (!$this->looksLikeTask($classReflection->getName())) {
            return [];
        }

        if ($classReflection->implementsInterface(self::TASK_INTERFACE)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Task classes must implement PHPNomad\Tasks\Interfaces\Task.'
            )
                ->identifier('phpnomad.task.notImplementing')
                ->build(),
        ];
    }

    private function looksLikeTask(string $className): bool
    {
        $shortName = substr($className, strrpos($className, '\\') + 1);

        if (str_ends_with($shortName, 'Task') && !str_contains($shortName, 'Handler')) {
            return true;
        }

        if (str_contains($className, '\Tasks\\') && !str_contains($className, 'Handler')) {
            return true;
        }

        return false;
    }
}
