<?php

namespace PHPNomad\PhpstanRules\Rules\Cache;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<InClassNode>
 */
class NoCacheStrategyInBusinessRule implements Rule
{
    private const CACHE_STRATEGY = 'PHPNomad\Cache\Interfaces\CacheStrategy';

    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();
        $originalNode = $node->getOriginalNode();

        if (!$originalNode instanceof Class_) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) === ClassType::Facade) {
            return [];
        }

        if ($this->resolver->isInitializer($classReflection)) {
            return [];
        }

        if ($classReflection->implementsInterface(self::CACHE_STRATEGY)) {
            return [];
        }

        if ($this->isCacheInfrastructure($classReflection->getName())) {
            return [];
        }

        if (!$classReflection->hasConstructor()) {
            return [];
        }

        $constructor = $classReflection->getConstructor();
        $cacheStrategyType = new ObjectType(self::CACHE_STRATEGY);
        $errors = [];

        foreach ($constructor->getVariants() as $variant) {
            foreach ($variant->getParameters() as $param) {
                $paramType = $param->getType();

                if ($cacheStrategyType->isSuperTypeOf($paramType)->yes()) {
                    $line = $this->findConstructorParameterLine($originalNode, $param->getName());

                    $errors[] = RuleErrorBuilder::message(
                        'Use CacheableService or a Facade instead of injecting CacheStrategy directly.'
                    )
                        ->identifier('phpnomad.cache.directStrategy')
                        ->line($line)
                        ->build();
                }
            }
        }

        return $errors;
    }

    private function isCacheInfrastructure(string $className): bool
    {
        $parts = explode('\\', $className);

        // Match classes where "Cache" is one of the first namespace segments,
        // e.g. PHPNomad\Cache\Services\Foo or Vendor\Cache\Impl\Bar
        return count($parts) >= 3 && ($parts[1] === 'Cache' || $parts[0] === 'Cache');
    }

    private function findConstructorParameterLine(Class_ $classNode, string $paramName): int
    {
        foreach ($classNode->stmts as $stmt) {
            if ($stmt instanceof ClassMethod && $stmt->name->toString() === '__construct') {
                foreach ($stmt->params as $param) {
                    if ($param->var instanceof Node\Expr\Variable && $param->var->name === $paramName) {
                        return $param->getStartLine();
                    }
                }

                return $stmt->getStartLine();
            }
        }

        return $classNode->getStartLine();
    }
}
