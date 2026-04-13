<?php

namespace PHPNomad\PhpstanRules\Rules\General;

use PhpParser\Node;
use PhpParser\Node\Stmt\Global_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Global_>
 */
class NoGlobalKeywordRule implements Rule
{
    public function getNodeType(): string
    {
        return Global_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'The "global" keyword must not be used. Use dependency injection instead.'
            )
                ->identifier('phpnomad.general.globalKeyword')
                ->build(),
        ];
    }
}
