<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;

/**
 * Collects what the unresettable state rule needs to know about each class:
 * its ancestors, whether it is abstract, whether it implements CanReset, and
 * whether the rule skips it.
 *
 * The rule skips initializers, composition roots such as the Application
 * class, registries (by default any class named *Registry), and the exempt
 * types. By default those are types whose objects live
 * for one call or one request (models, events, tasks, commands, exceptions,
 * Request and Response), facades, and PHPNomad's registry strategies for
 * events, console commands, action bindings and REST routes, which boot fills
 * and requests only read. The lists are configurable.
 *
 * @implements Collector<InClassNode, array{string, bool, list<string>, bool, bool, bool}>
 */
final class ClassLifetimeCollector implements Collector
{
    public const CAN_RESET = 'PHPNomad\Di\Interfaces\CanReset';

    /**
     * @param list<string> $exemptTypes Classes and interfaces whose implementations the rule skips.
     * @param list<string> $compositionRoots Class name patterns that wire the container. "*" wildcards allowed.
     * @param list<string> $registryClasses Class name patterns for registries that boot fills and requests only read.
     */
    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private ClassTypeResolver $classTypes,
        private bool $enabled = true,
        private array $exemptTypes = [],
        private array $compositionRoots = [],
        private array $registryClasses = []
    ) {
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        $class = $node->getClassReflection();
        if (!$class->isClass() || $class->isAnonymous()) {
            return null;
        }

        $name = $class->getName();

        return [
            $name,
            $class->isAbstract(),
            $class->getParentClassesNames(),
            $class->implementsInterface(self::CAN_RESET),
            $this->isSkipped($class),
            $this->exemptions->isExempt($name, $scope->getNamespace() ?? '', $scope->getFile()),
        ];
    }

    private function isSkipped(\PHPStan\Reflection\ClassReflection $class): bool
    {
        if ($this->classTypes->isInitializer($class)) {
            return true;
        }

        foreach ([...$this->compositionRoots, ...$this->registryClasses] as $pattern) {
            if (fnmatch(ltrim($pattern, '\\'), $class->getName(), FNM_NOESCAPE)) {
                return true;
            }
        }

        foreach ($this->exemptTypes as $type) {
            $type = ltrim($type, '\\');
            if ($class->getName() === $type || $class->implementsInterface($type) || $class->isSubclassOf($type)) {
                return true;
            }
        }

        return false;
    }
}
