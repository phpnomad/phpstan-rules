<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPNomad\PhpstanRules\Services\WriteTargetFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Collects every place that writes to a static property: assignment, compound
 * assignment, array append, increment and decrement, unset, a by-reference
 * foreach or list target, and passing the property to a by-reference parameter.
 *
 * @implements Collector<Node, list<array{string, string, int}>>
 */
final class StaticPropertyWriteCollector implements Collector
{
    private WriteTargetFinder $writes;

    public function __construct(private ReflectionProvider $reflectionProvider)
    {
        $this->writes = new WriteTargetFinder($reflectionProvider);
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        $targets = $this->writes->find($node, $scope, static fn(Expr $expr): bool => $expr instanceof StaticPropertyFetch);
        if ($targets === []) {
            return null;
        }

        $data = [];

        foreach ($targets as $target) {
            if (!$target instanceof StaticPropertyFetch) {
                continue;
            }
            $key = $this->resolve($target, $scope);
            if ($key !== null) {
                $data[] = [$key[0], $key[1], $node->getStartLine()];
            }
        }

        return $data === [] ? null : $data;
    }

    /**
     * @return array{string, string}|null The declaring class and the property name.
     */
    private function resolve(StaticPropertyFetch $fetch, Scope $scope): ?array
    {
        if (!$fetch->name instanceof Identifier || !$fetch->class instanceof Name) {
            return null;
        }

        $class = $this->writes->classNameOf($fetch->class, $scope);
        if ($class === null || !$this->reflectionProvider->hasClass($class)) {
            return null;
        }

        $reflection = $this->reflectionProvider->getClass($class);
        $name = $fetch->name->toString();

        if (!$reflection->hasNativeProperty($name)) {
            return null;
        }

        return [$reflection->getNativeProperty($name)->getDeclaringClass()->getName(), $name];
    }
}
