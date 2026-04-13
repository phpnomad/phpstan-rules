<?php

namespace PHPNomad\PhpstanRules\Rules\Adapters;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class AdaptersMustImplementRule implements Rule
{
    private const MODEL_ADAPTER_INTERFACE = 'PHPNomad\Datastore\Interfaces\ModelAdapter';
    private const MUTATION_ADAPTER_INTERFACE = 'PHPNomad\Mutator\Interfaces\MutationAdapter';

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

        if (!$this->looksLikeAdapter($className, $originalNode)) {
            return [];
        }

        if ($classReflection->implementsInterface(self::MUTATION_ADAPTER_INTERFACE)) {
            return [];
        }

        if ($classReflection->implementsInterface(self::MODEL_ADAPTER_INTERFACE)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Adapter classes must implement PHPNomad\Datastore\Interfaces\ModelAdapter.'
            )
                ->identifier('phpnomad.adapter.notImplementing')
                ->build(),
        ];
    }

    private function looksLikeAdapter(string $className, Class_ $node): bool
    {
        $shortName = substr($className, strrpos($className, '\\') + 1);

        if (str_ends_with($shortName, 'Adapter')) {
            return true;
        }

        if ($node->namespacedName !== null) {
            $namespace = $node->namespacedName->toString();
            if (str_contains($namespace, '\Adapters\\')) {
                return true;
            }
        }

        return false;
    }
}
