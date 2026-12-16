<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Stmt\Property;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;

/**
 * Collects every static property that is not exempt, so the rule can match
 * them against the writes found elsewhere in the code base.
 *
 * @implements Collector<Property, list<array{string, string, string, int}>>
 */
final class StaticPropertyDeclarationCollector implements Collector
{
    private const FACADE_BASE = 'PHPNomad\Facade\Abstracts\Facade';
    private const CAN_SET_CONTAINER = 'PHPNomad\Di\Interfaces\CanSetContainer';
    private const WITH_INSTANCE = 'PHPNomad\Singleton\Traits\WithInstance';

    /**
     * @param list<string> $containerTypes Types that count as "the container".
     */
    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private bool $enabled = true,
        private array $containerTypes = []
    ) {
    }

    public function getNodeType(): string
    {
        return Property::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$this->enabled || !$node->isStatic()) {
            return null;
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return null;
        }

        $declaringName = $scope->isInTrait()
            ? $scope->getTraitReflection()->getName()
            : $classReflection->getName();
        $namespace = $scope->getNamespace() ?? '';

        if ($this->exemptions->isExempt($declaringName, $namespace, $scope->getFile())
            || $this->exemptions->isExempt($classReflection->getName(), $namespace, $scope->getFile())) {
            return null;
        }

        $data = [];

        foreach ($node->props as $prop) {
            $name = $prop->name->toString();

            if ($this->holdsOnlyContainer($scope, $classReflection, $declaringName, $name)) {
                continue;
            }

            $data[] = [$classReflection->getName(), $name, $declaringName . '::$' . $name, $prop->getStartLine()];
        }

        return $data === [] ? null : $data;
    }

    /**
     * @param \PHPStan\Reflection\ClassReflection $classReflection
     */
    private function holdsOnlyContainer(Scope $scope, $classReflection, string $declaringName, string $name): bool
    {
        // The WithInstance trait keeps one object per process on purpose.
        if ($name === 'instance' && ($declaringName === self::WITH_INSTANCE || array_key_exists(self::WITH_INSTANCE, $classReflection->getTraits(true)))) {
            return true;
        }

        $isFacade = $classReflection->isSubclassOf(self::FACADE_BASE)
            || $classReflection->implementsInterface(self::CAN_SET_CONTAINER);

        if ($isFacade && in_array($name, ['instance', 'container'], true)) {
            return true;
        }

        if (!$classReflection->hasNativeProperty($name)) {
            return false;
        }

        $type = TypeCombinator::removeNull($classReflection->getNativeProperty($name)->getReadableType());
        if ($type->isObject()->no() || $type->getObjectClassNames() === []) {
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
