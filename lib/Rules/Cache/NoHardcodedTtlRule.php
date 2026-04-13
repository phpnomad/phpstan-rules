<?php

namespace PHPNomad\PhpstanRules\Rules\Cache;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\Int_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
class NoHardcodedTtlRule implements Rule
{
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->toString() !== 'set') {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $cacheType = new ObjectType('PHPNomad\Cache\Interfaces\CacheStrategy');

        if (!$cacheType->isSuperTypeOf($callerType)->yes()) {
            return [];
        }

        if (count($node->getArgs()) < 3) {
            return [];
        }

        $ttlValue = $node->getArgs()[2]->value;

        if ($ttlValue instanceof Int_) {
            return [
                RuleErrorBuilder::message(
                    'Do not hardcode TTL values. Use a CachePolicy or configuration constant instead.'
                )
                    ->identifier('phpnomad.cache.hardcodedTtl')
                    ->build(),
            ];
        }

        if ($ttlValue instanceof UnaryMinus && $ttlValue->expr instanceof Int_) {
            return [
                RuleErrorBuilder::message(
                    'Do not hardcode TTL values. Use a CachePolicy or configuration constant instead.'
                )
                    ->identifier('phpnomad.cache.hardcodedTtl')
                    ->build(),
            ];
        }

        return [];
    }
}
