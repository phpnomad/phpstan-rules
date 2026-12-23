<?php

namespace PHPNomad\PhpstanRules\Rules\StackElevator;

use PhpParser\Node;
use PHPNomad\PhpstanRules\Enums\StackLayer;
use PHPNomad\PhpstanRules\Services\StackElevatorLayerResolver;
use PHPNomad\PhpstanRules\Services\StackElevatorNameExtractor;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Stack Elevator: the Service layer implements business logic without
 * knowing which platform it runs on. Service code must not import or
 * reference Platform-layer symbols — dependencies only point toward Core
 * (Platform → Service → Core).
 *
 * @implements Rule<Node>
 */
class ServiceLayerPurityRule implements Rule
{
    /**
     * @param list<string> $denylist Namespace prefixes outside the configured roots that Service code must not reference.
     */
    public function __construct(
        private StackElevatorLayerResolver $resolver,
        private StackElevatorNameExtractor $extractor = new StackElevatorNameExtractor(),
        private bool $enabled = true,
        private array $denylist = []
    ) {
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled) {
            return [];
        }

        $names = $this->extractor->extract($node);

        if ($names === []) {
            return [];
        }

        $namespace = $scope->getNamespace();

        if ($namespace === null
            || !$this->resolver->isUnderRoots($namespace)
            || $this->resolver->layerOfNamespace($namespace) !== StackLayer::Service
            || $this->resolver->isExcluded($namespace)
        ) {
            return [];
        }

        $errors = [];

        foreach ($names as $name) {
            $target = $scope->resolveName($name);

            if ($this->resolver->isUnderRoots($target)) {
                if ($this->resolver->layerOfSymbol($target) === StackLayer::Platform) {
                    $errors[] = RuleErrorBuilder::message(sprintf(
                        'Service layer must not depend on the Platform layer: %s is Platform-layer code. Stack Elevator: dependencies only point toward Core (Platform → Service → Core). Define a Core contract and let the Platform layer implement it.',
                        $target
                    ))
                        ->identifier('phpnomad.stackElevator.serviceDependsOnPlatform')
                        ->line($name->getStartLine())
                        ->build();
                }

                continue;
            }

            if ($this->resolver->matchesAnyPrefix($target, $this->denylist)) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Service layer must stay platform-agnostic: %s is denylisted for Service code by the Stack Elevator configuration (phpNomadStackElevator.serviceDenylist). Wrap it behind a Core contract implemented in the Platform layer.',
                    $target
                ))
                    ->identifier('phpnomad.stackElevator.serviceDenylist')
                    ->line($name->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }
}
