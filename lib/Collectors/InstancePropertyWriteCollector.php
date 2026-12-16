<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PHPNomad\PhpstanRules\Services\WriteTargetFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;

/**
 * Collects writes to a property of $this outside the constructor.
 *
 * A write in the constructor sets up the object. A write anywhere else changes
 * it while it serves calls, and in a long-running worker the object the
 * container keeps serves many requests. The rule decides which of these
 * classes the container keeps.
 *
 * Writes in __clone, __wakeup, __unserialize and setContainer() set up a new
 * or rebuilt object and are skipped, as are static, readonly and
 * container-typed properties.
 *
 * @implements Collector<Node, list<array{string, string, int}>>
 */
final class InstancePropertyWriteCollector implements Collector
{
    private const SETUP_METHODS = ['__construct', '__clone', '__wakeup', '__unserialize', '__set_state', 'setcontainer'];

    private WriteTargetFinder $writes;

    /**
     * @param list<string> $containerTypes Types that count as "the container".
     */
    public function __construct(
        ReflectionProvider $reflectionProvider,
        private bool $enabled = true,
        private array $containerTypes = []
    ) {
        $this->writes = new WriteTargetFinder($reflectionProvider);
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$this->enabled || !$scope->isInClass()) {
            return null;
        }

        $function = $scope->getFunction();
        if ($function === null || in_array(strtolower($function->getName()), self::SETUP_METHODS, true)) {
            return null;
        }

        $targets = $this->writes->find($node, $scope, static fn(Expr $expr): bool => $expr instanceof PropertyFetch
            && $expr->var instanceof Variable
            && $expr->var->name === 'this'
            && $expr->name instanceof Identifier);

        if ($targets === []) {
            return null;
        }

        $class = $scope->getClassReflection();
        if ($class->isAnonymous()) {
            return null;
        }

        $data = [];

        foreach ($targets as $target) {
            if (!$target instanceof PropertyFetch || !$target->name instanceof Identifier) {
                continue;
            }

            $name = $target->name->toString();
            if (!$class->hasNativeProperty($name)) {
                continue;
            }

            $property = $class->getNativeProperty($name);
            if ($property->isStatic() || $property->isReadOnly() || $this->holdsContainer($property->getReadableType())) {
                continue;
            }

            $data[] = [$class->getName(), $name, $node->getStartLine()];
        }

        return $data === [] ? null : $data;
    }

    private function holdsContainer(\PHPStan\Type\Type $type): bool
    {
        $type = TypeCombinator::removeNull($type);
        if (!$type->isObject()->yes()) {
            return false;
        }

        foreach ($this->containerTypes as $containerType) {
            if ((new ObjectType($containerType))->isSuperTypeOf($type)->yes()) {
                return true;
            }
        }

        return false;
    }
}
