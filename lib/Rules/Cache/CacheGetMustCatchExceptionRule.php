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
class CacheGetMustCatchExceptionRule implements Rule
{
    private const CACHE_STRATEGY = 'PHPNomad\Cache\Interfaces\CacheStrategy';
    private const FACADE = 'PHPNomad\Facade\Abstracts\Facade';

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->toString() !== 'get') {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $cacheType = new ObjectType(self::CACHE_STRATEGY);

        if (!$cacheType->isSuperTypeOf($callerType)->yes()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();

        if ($classReflection === null) {
            return [];
        }

        if ($classReflection->implementsInterface(self::CACHE_STRATEGY)) {
            return [];
        }

        $parent = $classReflection->getParentClass();
        while ($parent !== null) {
            if ((string) $parent->getName() === self::FACADE) {
                return [];
            }
            $parent = $parent->getParentClass();
        }

        return [
            RuleErrorBuilder::message(
                'CacheStrategy::get() throws CachedItemNotFoundException. Ensure this call is wrapped in a try/catch.'
            )
                ->identifier('phpnomad.cache.uncaughtException')
                ->tip('Catch CachedItemNotFoundException or use the Cache facade\'s load() method instead.')
                ->build(),
        ];
    }
}
