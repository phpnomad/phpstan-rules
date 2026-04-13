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
class EventsMustImplementRule implements Rule
{
    private const EVENT_INTERFACE = 'PHPNomad\Events\Interfaces\Event';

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

        $className = $classReflection->getName();

        if (!$this->looksLikeEvent($className, $originalNode)) {
            return [];
        }

        if ($classReflection->implementsInterface(self::EVENT_INTERFACE)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Event classes must implement PHPNomad\Events\Interfaces\Event with a static getId() method.'
            )
                ->identifier('phpnomad.event.notImplementing')
                ->build(),
        ];
    }

    private function looksLikeEvent(string $className, Class_ $node): bool
    {
        $shortName = substr($className, strrpos($className, '\\') + 1);

        if (str_contains($shortName, 'Event')) {
            return true;
        }

        if ($node->namespacedName !== null) {
            $namespace = $node->namespacedName->toString();
            if (str_contains($namespace, '\Events\\')) {
                return true;
            }
        }

        return false;
    }
}
