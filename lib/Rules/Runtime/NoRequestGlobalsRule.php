<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags reads and writes of the request superglobals and of $GLOBALS.
 *
 * The "global" keyword has its own rule, NoGlobalKeywordRule, which honors the
 * same exemptions.
 *
 * @implements Rule<Variable>
 */
class NoRequestGlobalsRule implements Rule
{
    private const SUPERGLOBALS = ['_SERVER', '_GET', '_POST', '_COOKIE', '_FILES', '_REQUEST', '_SESSION'];

    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private bool $enabled = true
    ) {
    }

    public function getNodeType(): string
    {
        return Variable::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled || !is_string($node->name)) {
            return [];
        }

        $isSuperglobal = in_array($node->name, self::SUPERGLOBALS, true);
        if (!$isSuperglobal && $node->name !== 'GLOBALS') {
            return [];
        }

        $class = $scope->isInClass() ? $scope->getClassReflection()->getName() : null;
        if ($this->exemptions->isExempt($class, $scope->getNamespace() ?? '', $scope->getFile())) {
            return [];
        }

        if ($isSuperglobal) {
            return [
                RuleErrorBuilder::message(sprintf(
                    'Request superglobal $%s must not be used outside the platform layer. A long-running worker shares it between requests.',
                    $node->name
                ))
                    ->identifier('phpnomad.runtime.superglobal')
                    ->tip('Read the current request through the PHPNomad Request interface instead.')
                    ->build(),
            ];
        }

        return [
            RuleErrorBuilder::message(
                '$GLOBALS must not be used outside the platform layer. It holds state that outlives a request in a long-running worker.'
            )
                ->identifier('phpnomad.runtime.globalsArray')
                ->tip('Inject the value, or hold it in an object the container manages and implement CanReset.')
                ->build(),
        ];
    }
}
