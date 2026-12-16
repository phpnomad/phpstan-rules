<?php

namespace PHPNomad\PhpstanRules\Rules\General;

use PhpParser\Node;
use PhpParser\Node\Stmt\Global_;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags the "global" keyword. Platform-layer code and exempt classes may use it.
 *
 * @implements Rule<Global_>
 */
class NoGlobalKeywordRule implements Rule
{
    public function __construct(private ?RuntimeStateExemptions $exemptions = null)
    {
    }

    public function getNodeType(): string
    {
        return Global_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->exemptions !== null) {
            $class = $scope->isInClass() ? $scope->getClassReflection()->getName() : null;
            if ($this->exemptions->isExempt($class, $scope->getNamespace() ?? '', $scope->getFile())) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(
                'The "global" keyword must not be used. Use dependency injection instead.'
            )
                ->identifier('phpnomad.general.globalKeyword')
                ->build(),
        ];
    }
}
