<?php

namespace PHPNomad\PhpstanRules\Rules\Console;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class CommandsMustImplementRule implements Rule
{
    private const COMMAND_INTERFACE = 'PHPNomad\Console\Interfaces\Command';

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

        if (!$this->looksLikeCommand($classReflection->getName())) {
            return [];
        }

        if ($classReflection->implementsInterface(self::COMMAND_INTERFACE)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Command classes must implement PHPNomad\Console\Interfaces\Command.'
            )
                ->identifier('phpnomad.command.notImplementing')
                ->build(),
        ];
    }

    private function looksLikeCommand(string $className): bool
    {
        $shortName = substr($className, strrpos($className, '\\') + 1);

        if (str_ends_with($shortName, 'Command')) {
            return true;
        }

        if (str_contains($className, '\Commands\\')) {
            return true;
        }

        return false;
    }
}
