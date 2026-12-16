<?php

namespace PHPNomad\PhpstanRules\Services;

use PhpParser\Node;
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
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Unset_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Finds the expressions a node writes to.
 *
 * A node writes when it assigns (plain, compound, or by reference), increments
 * or decrements, unsets, uses a by-reference foreach or list target, or passes
 * a value to a by-reference parameter. Array dimensions and list
 * destructuring lead back to the expression that holds the array, so
 * "$this->cache[$key] = 1" writes to "$this->cache".
 *
 * The caller decides which written expressions it cares about, for example
 * static property fetches or properties of $this.
 */
final class WriteTargetFinder
{
    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    /**
     * @param callable(Expr): bool $isTarget
     * @return list<Expr>
     */
    public function find(Node $node, Scope $scope, callable $isTarget): array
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
            array_push($exprs, ...$this->byReferenceArguments($node, $scope, $isTarget));
        }

        $targets = [];
        foreach ($exprs as $expr) {
            $this->collect($expr, $isTarget, $targets);
        }

        return $targets;
    }

    /**
     * Walks an assignment target down to the expressions that match.
     *
     * @param callable(Expr): bool $isTarget
     * @param list<Expr> $targets
     */
    private function collect(Node $expr, callable $isTarget, array &$targets): void
    {
        if ($expr instanceof ArrayDimFetch) {
            $this->collect($expr->var, $isTarget, $targets);
        } elseif ($expr instanceof Expr\Array_ || $expr instanceof Expr\List_) {
            foreach ($expr->items as $item) {
                if ($item !== null) {
                    $this->collect($item->value, $isTarget, $targets);
                }
            }
        } elseif ($expr instanceof Expr && $isTarget($expr)) {
            $targets[] = $expr;
        }
    }

    /**
     * @param callable(Expr): bool $isTarget
     * @return list<Expr>
     */
    private function byReferenceArguments(FuncCall|MethodCall|NullsafeMethodCall|StaticCall|New_ $call, Scope $scope, callable $isTarget): array
    {
        $args = $call->getArgs();
        $hasTargetArg = false;
        foreach ($args as $arg) {
            $value = $arg->value;
            while ($value instanceof ArrayDimFetch) {
                $value = $value->var;
            }
            if ($isTarget($value)) {
                $hasTargetArg = true;
                break;
            }
        }
        if (!$hasTargetArg) {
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
     * Resolves a class name as written, including self, static and parent.
     */
    public function classNameOf(Name $name, Scope $scope): ?string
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
