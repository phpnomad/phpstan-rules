<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Collects where classes are built with "new", and whether each site is
 * container wiring or ordinary code.
 *
 * Wiring builds an object the container keeps: a "new" inside a closure passed
 * to a bind* call (bindFactory, bind, and so on), or anywhere in an
 * initializer or a composition root such as the Application class. Ordinary
 * code builds an object for one call. A class that ordinary code builds is not
 * a long-lived service. A class that only wiring builds, or that the container
 * autowires and nothing builds by hand, is.
 *
 * Code outside any class or function, such as a front controller script, is
 * skipped. It neither proves nor disproves that a class is a service.
 *
 * @implements Collector<Node, list<array{string, string, int}>>
 */
final class InstantiationCollector implements Collector
{
    public const WIRING = 'wiring';
    public const CALL = 'call';
    public const BINDING = 'binding';

    private NodeFinder $finder;

    /**
     * @param list<string> $compositionRoots Class name patterns that wire the container. "*" wildcards allowed.
     */
    public function __construct(
        private ClassTypeResolver $classTypes,
        private bool $enabled = true,
        private array $compositionRoots = []
    ) {
        $this->finder = new NodeFinder();
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        if ($node instanceof New_) {
            return $this->fromNew($node, $scope);
        }

        if (($node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall)
            && $node->name instanceof Identifier
            && str_starts_with(strtolower($node->name->toString()), 'bind')) {
            return $this->fromBinding($node, $scope);
        }

        return null;
    }

    /**
     * @return list<array{string, string, int}>|null
     */
    private function fromNew(New_ $node, Scope $scope): ?array
    {
        if (!$node->class instanceof Name) {
            return null;
        }

        if (!$scope->isInClass() && $scope->getFunction() === null) {
            return null;
        }

        $class = $this->resolve($node->class, $scope);
        if ($class === null) {
            return null;
        }

        return [[$class, $this->isWiringScope($scope) ? self::WIRING : self::CALL, $node->getStartLine()]];
    }

    /**
     * Records each "new" inside a factory closure handed to the container.
     *
     * @return list<array{string, string, int}>|null
     */
    private function fromBinding(MethodCall|NullsafeMethodCall|StaticCall $call, Scope $scope): ?array
    {
        $data = [];

        foreach ($call->getArgs() as $arg) {
            if (!$arg->value instanceof Closure && !$arg->value instanceof ArrowFunction) {
                continue;
            }

            /** @var list<New_> $news */
            $news = $this->finder->findInstanceOf([$arg->value], New_::class);
            foreach ($news as $new) {
                if (!$new->class instanceof Name) {
                    continue;
                }
                $class = $this->resolve($new->class, $scope);
                if ($class !== null) {
                    $data[] = [$class, self::BINDING, $new->getStartLine()];
                }
            }
        }

        return $data === [] ? null : $data;
    }

    private function isWiringScope(Scope $scope): bool
    {
        $class = $scope->getClassReflection();
        if ($class === null) {
            return false;
        }

        if ($this->classTypes->isInitializer($class)) {
            return true;
        }

        foreach ($this->compositionRoots as $pattern) {
            if (fnmatch(ltrim($pattern, '\\'), $class->getName(), FNM_NOESCAPE)) {
                return true;
            }
        }

        return false;
    }

    private function resolve(Name $name, Scope $scope): ?string
    {
        $lower = strtolower($name->toString());

        if (in_array($lower, ['self', 'static'], true)) {
            return $scope->getClassReflection()?->getName();
        }

        if ($lower === 'parent') {
            return $scope->getClassReflection()?->getParentClass()?->getName();
        }

        return $scope->resolveName($name);
    }
}
