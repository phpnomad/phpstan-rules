<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\TryCatch;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Collects properties of $this that a finally block assigns.
 *
 * A method that sets a property and puts it back in a finally block scopes
 * the value to the call, as in "$this->depth++; try { ... } finally {
 * $this->depth--; }" or a saved and restored "current" value. The value
 * cannot outlive the call, so the unresettable state rule skips it.
 *
 * @implements Collector<TryCatch, list<array{string, string}>>
 */
final class FinallyRestoreCollector implements Collector
{
    private NodeFinder $finder;

    public function __construct(private bool $enabled = true)
    {
        $this->finder = new NodeFinder();
    }

    public function getNodeType(): string
    {
        return TryCatch::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$this->enabled || $node->finally === null || !$scope->isInClass()) {
            return null;
        }

        $class = $scope->getClassReflection()->getName();
        $data = [];

        $writes = $this->finder->find($node->finally->stmts, static fn(Node $n): bool => $n instanceof Assign
            || $n instanceof Node\Expr\AssignOp
            || $n instanceof Node\Expr\PreDec
            || $n instanceof Node\Expr\PostDec
            || $n instanceof Node\Expr\PreInc
            || $n instanceof Node\Expr\PostInc);

        foreach ($writes as $write) {
            /** @var Assign|Node\Expr\AssignOp|Node\Expr\PreDec|Node\Expr\PostDec|Node\Expr\PreInc|Node\Expr\PostInc $write */
            $target = $write->var;
            if ($target instanceof PropertyFetch
                && $target->var instanceof Variable
                && $target->var->name === 'this'
                && $target->name instanceof Identifier) {
                $data[] = [$class, $target->name->toString()];
            }
        }

        return $data === [] ? null : $data;
    }
}
