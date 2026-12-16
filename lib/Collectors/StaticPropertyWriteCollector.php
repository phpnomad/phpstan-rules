<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Unset_;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ParametersAcceptorSelector;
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
    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        $targets = $this->targets($node, $scope);
        if ($targets === []) {
            return null;
        }

        $data = [];

        foreach ($targets as $target) {
            $key = $this->resolve($target, $scope);
            if ($key !== null) {
                $data[] = [$key[0], $key[1], $node->getStartLine()];
            }
        }

        return $data === [] ? null : $data;
    }

    /**
     * @return list<StaticPropertyFetch>
     */
    private function targets(Node $node, Scope $scope): array
    {
        $exprs = [];

        if ($node instanceof Assign || $node instanceof AssignRef) {
            $exprs[] = $node->var;
            if ($node instanceof AssignRef) {
                $exprs[] = $node->expr;
            }
        } elseif ($node instanceof AssignOp) {
            $exprs[] = $node->var;
        } elseif ($node instanceof PreInc || $node instanceof PostInc || $node instanceof PreDec || $node instanceof PostDec) {
            $exprs[] = $node->var;
        } elseif ($node instanceof Unset_) {
            array_push($exprs, ...$node->vars);
        } elseif ($node instanceof Foreach_) {
            $exprs[] = $node->valueVar;
            if ($node->keyVar !== null) {
                $exprs[] = $node->keyVar;
            }
        } elseif ($node instanceof FuncCall || $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall || $node instanceof New_) {
            array_push($exprs, ...$this->byReferenceArguments($node, $scope));
        }

        $fetches = [];
        foreach ($exprs as $expr) {
            $this->collectFetches($expr, $fetches);
        }

        return $fetches;
    }

    /**
     * Walks an assignment target and records the static property it writes to.
     * Array dimensions and list destructuring lead back to the property.
     *
     * @param list<StaticPropertyFetch> $fetches
     */
    private function collectFetches(Node $expr, array &$fetches): void
    {
        if ($expr instanceof ArrayDimFetch) {
            $this->collectFetches($expr->var, $fetches);
        } elseif ($expr instanceof StaticPropertyFetch) {
            $fetches[] = $expr;
        } elseif ($expr instanceof Expr\Array_ || $expr instanceof Expr\List_) {
            foreach ($expr->items as $item) {
                if ($item !== null) {
                    $this->collectFetches($item->value, $fetches);
                }
            }
        }
    }

    /**
     * @return list<Expr>
     */
    private function byReferenceArguments(FuncCall|MethodCall|NullsafeMethodCall|StaticCall|New_ $call, Scope $scope): array
    {
        $args = $call->getArgs();
        $hasStaticArg = false;
        foreach ($args as $arg) {
            if ($this->containsStaticPropertyFetch($arg->value)) {
                $hasStaticArg = true;
                break;
            }
        }
        if (!$hasStaticArg) {
            return [];
        }

        try {
            $variants = $this->variantsOf($call, $scope);
        } catch (\Throwable) {
            return [];
        }

        if ($variants === null) {
            return [];
        }

        try {
            $acceptor = ParametersAcceptorSelector::selectFromArgs($scope, $args, $variants);
        } catch (\Throwable) {
            return [];
        }

        $parameters = $acceptor->getParameters();
        $exprs = [];

        foreach ($args as $position => $arg) {
            $parameter = $parameters[$position] ?? (($parameters !== [] && end($parameters)->isVariadic()) ? end($parameters) : null);
            if ($parameter !== null && !$parameter->passedByReference()->no()) {
                $exprs[] = $arg->value;
            }
        }

        return $exprs;
    }

    private function containsStaticPropertyFetch(Expr $expr): bool
    {
        while ($expr instanceof ArrayDimFetch) {
            $expr = $expr->var;
        }

        return $expr instanceof StaticPropertyFetch;
    }

    /**
     * @return list<\PHPStan\Reflection\ParametersAcceptor>|null
     */
    private function variantsOf(FuncCall|MethodCall|NullsafeMethodCall|StaticCall|New_ $call, Scope $scope): ?array
    {
        if ($call instanceof FuncCall) {
            if (!$call->name instanceof Name || !$this->reflectionProvider->hasFunction($call->name, $scope)) {
                return null;
            }

            return $this->reflectionProvider->getFunction($call->name, $scope)->getVariants();
        }

        if ($call instanceof New_) {
            if (!$call->class instanceof Name) {
                return null;
            }
            $class = $this->classNameOf($call->class, $scope);
            if ($class === null || !$this->reflectionProvider->hasClass($class)) {
                return null;
            }
            $reflection = $this->reflectionProvider->getClass($class);
            if (!$reflection->hasConstructor()) {
                return null;
            }

            return $reflection->getConstructor()->getVariants();
        }

        if (!$call->name instanceof Identifier) {
            return null;
        }

        if ($call instanceof StaticCall) {
            if (!$call->class instanceof Name) {
                return null;
            }
            $class = $this->classNameOf($call->class, $scope);
            if ($class === null || !$this->reflectionProvider->hasClass($class)) {
                return null;
            }
            $reflection = $this->reflectionProvider->getClass($class);
        } else {
            $classNames = $scope->getType($call->var)->getObjectClassReflections();
            if ($classNames === []) {
                return null;
            }
            $reflection = $classNames[0];
        }

        $method = $call->name->toString();
        if (!$reflection->hasMethod($method)) {
            return null;
        }

        return $reflection->getMethod($method, $scope)->getVariants();
    }

    /**
     * @return array{string, string}|null The declaring class and the property name.
     */
    private function resolve(StaticPropertyFetch $fetch, Scope $scope): ?array
    {
        if (!$fetch->name instanceof Identifier || !$fetch->class instanceof Name) {
            return null;
        }

        $class = $this->classNameOf($fetch->class, $scope);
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

    private function classNameOf(Name $name, Scope $scope): ?string
    {
        $lower = strtolower($name->toString());

        if (in_array($lower, ['self', 'static', 'parent'], true)) {
            $reflection = $scope->getClassReflection();
            if ($reflection === null) {
                return null;
            }
            if ($lower === 'parent') {
                $parent = $reflection->getParentClass();

                return $parent?->getName();
            }

            return $reflection->getName();
        }

        return $scope->resolveName($name);
    }
}
