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
 * Stack Elevator: the Core layer holds pure business concepts and must
 * stay framework-agnostic. Core code must not import or reference
 * Service-layer or Platform-layer symbols — dependencies only point
 * toward Core (Platform → Service → Core).
 *
 * @implements Rule<Node>
 */
class CoreLayerPurityRule implements Rule
{
    /**
     * @param list<string> $denylist Namespace prefixes outside the configured roots that Core code must not reference.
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
            || $this->resolver->layerOfNamespace($namespace) !== StackLayer::Core
            || $this->resolver->isExcluded($namespace)
        ) {
            return [];
        }

        $errors = [];

        foreach ($names as $name) {
            $target = $scope->resolveName($name);

            if ($this->resolver->isUnderRoots($target)) {
                $targetLayer = $this->resolver->layerOfSymbol($target);

                if ($targetLayer === StackLayer::Service) {
                    $errors[] = RuleErrorBuilder::message(sprintf(
                        'Core layer must not depend on the Service layer: %s is Service-layer code. Stack Elevator: dependencies only point toward Core (Platform → Service → Core). Move the abstraction into Core or invert the dependency.',
                        $target
                    ))
                        ->identifier('phpnomad.stackElevator.coreDependsOnService')
                        ->line($name->getStartLine())
                        ->build();
                } elseif ($targetLayer === StackLayer::Platform) {
                    $errors[] = RuleErrorBuilder::message(sprintf(
                        'Core layer must not depend on the Platform layer: %s is Platform-layer code. Stack Elevator: dependencies only point toward Core (Platform → Service → Core). Define a Core contract and implement it in the Platform layer.',
                        $target
                    ))
                        ->identifier('phpnomad.stackElevator.coreDependsOnPlatform')
                        ->line($name->getStartLine())
                        ->build();
                }

                continue;
            }

            if ($this->resolver->matchesAnyPrefix($target, $this->denylist)) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Core layer must stay framework-agnostic: %s is denylisted for Core code by the Stack Elevator configuration (phpNomadStackElevator.coreDenylist). Wrap it behind a Core contract implemented in Service or Platform.',
                    $target
                ))
                    ->identifier('phpnomad.stackElevator.coreDenylist')
                    ->line($name->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }
}
