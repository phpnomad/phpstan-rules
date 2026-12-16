<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PhpParser\Node\Stmt\Static_;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Static_>
 */
class NoStaticVariableRule implements Rule
{
    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private bool $enabled = true
    ) {
    }

    public function getNodeType(): string
    {
        return Static_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled || !$scope->isInClass() && $scope->getFunction() === null) {
            return [];
        }

        $class = $scope->isInClass() ? $scope->getClassReflection()->getName() : null;
        if ($this->exemptions->isExempt($class, $scope->getNamespace() ?? '', $scope->getFile())) {
            return [];
        }

        $errors = [];

        foreach ($node->vars as $var) {
            $name = is_string($var->var->name) ? '$' . $var->var->name : 'variable';

            $errors[] = RuleErrorBuilder::message(sprintf(
                'Static variable %s keeps its value between calls, and in a long-running worker between requests.',
                $name
            ))
                ->identifier('phpnomad.runtime.staticVariable')
                ->line($var->getStartLine())
                ->tip('Hold the state in an object the container manages and implement CanReset.')
                ->build();
        }

        return $errors;
    }
}
