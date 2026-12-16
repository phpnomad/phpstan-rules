<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PhpParser\Node\Expr\Exit_;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags exit and die inside a class outside the platform layer.
 *
 * Under php-fpm, exit ends one request. In a long-running worker it ends the
 * worker, and the request in progress gets no response from the app. A
 * controller returns a Response instead, and code after a streamed body
 * returns a Response marked as sent.
 *
 * Code outside a class, such as a CLI script, a front controller or a helper
 * function in either, may exit. So may the platform layer, which owns the
 * process.
 *
 * @implements Rule<Exit_>
 */
class NoExitRule implements Rule
{
    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private bool $enabled = true
    ) {
    }

    public function getNodeType(): string
    {
        return Exit_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled) {
            return [];
        }

        if (!$scope->isInClass()) {
            return [];
        }

        $class = $scope->getClassReflection()->getName();
        if ($this->exemptions->isExempt($class, $scope->getNamespace() ?? '', $scope->getFile())) {
            return [];
        }

        $kind = $node->getAttribute('kind') === Exit_::KIND_DIE ? 'die' : 'exit';

        return [
            RuleErrorBuilder::message(sprintf(
                '%s must not be called outside the platform layer. In a long-running worker it stops the worker, not just the request.',
                $kind
            ))
                ->identifier('phpnomad.runtime.exit')
                ->tip('Return a Response. After streaming a body yourself, return a Response that knows the body was sent.')
                ->build(),
        ];
    }
}
