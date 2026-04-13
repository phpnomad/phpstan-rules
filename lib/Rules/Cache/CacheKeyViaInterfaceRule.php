<?php

namespace PHPNomad\PhpstanRules\Rules\Cache;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
class CacheKeyViaInterfaceRule implements Rule
{
    private const CACHE_STRATEGY = 'PHPNomad\Cache\Interfaces\CacheStrategy';

    private const KEY_METHODS = ['get', 'set', 'delete', 'exists'];

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        if (!in_array($node->name->toString(), self::KEY_METHODS, true)) {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $cacheType = new ObjectType(self::CACHE_STRATEGY);

        if (!$cacheType->isSuperTypeOf($callerType)->yes()) {
            return [];
        }

        if (count($node->getArgs()) < 1) {
            return [];
        }

        $keyArg = $node->getArgs()[0]->value;

        if ($keyArg instanceof \PhpParser\Node\Expr\BinaryOp\Concat
            || $keyArg instanceof \PhpParser\Node\Scalar\InterpolatedString) {
            return [
                RuleErrorBuilder::message(
                    'Use HasCacheKey interface for cache key generation instead of string concatenation.'
                )
                    ->identifier('phpnomad.cache.stringConcatKey')
                    ->build(),
            ];
        }

        return [];
    }
}
