<?php

namespace PHPNomad\PhpstanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPNomad\PhpstanRules\Services\HttpMessageTypes;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Collects constructor parameters typed as a Request or Response that the
 * constructor keeps in a property, either by promotion or by assigning the
 * parameter to $this.
 *
 * Controllers, Request and Response implementations, exempt classes and the
 * platform layer are skipped.
 *
 * @implements Collector<ClassMethod, list<array{string, string, int}>>
 */
final class CapturedHttpMessageCollector implements Collector
{
    private NodeFinder $finder;

    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private HttpMessageTypes $messages,
        private ClassTypeResolver $classTypes,
        private bool $enabled = true
    ) {
        $this->finder = new NodeFinder();
    }

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!$this->enabled || $node->name->toLowerString() !== '__construct' || !$scope->isInClass()) {
            return null;
        }

        $class = $scope->getClassReflection();
        if ($class->isAnonymous()
            || $this->messages->isMessageClass($class)
            || $this->classTypes->resolve($class) === ClassType::Controller
            || $this->exemptions->isExempt($class->getName(), $scope->getNamespace() ?? '', $scope->getFile())
            || !$class->hasConstructor()) {
            return null;
        }

        $parameters = [];
        foreach ($class->getConstructor()->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                $parameters[$parameter->getName()] = $parameter;
            }
            break;
        }

        $stored = $this->paramsStoredInProperties($node);
        $data = [];

        foreach ($node->params as $param) {
            if (!$param->var instanceof Variable || !is_string($param->var->name)) {
                continue;
            }

            $name = $param->var->name;
            if (!isset($parameters[$name])) {
                continue;
            }

            $kind = $this->messages->messageKind($parameters[$name]->getNativeType());
            if ($kind === null || (!$param->isPromoted() && !isset($stored[$name]))) {
                continue;
            }

            $data[] = [$class->getName(), $kind, $param->getStartLine()];
        }

        return $data === [] ? null : $data;
    }

    /**
     * Names of constructor parameters assigned straight to a property of $this.
     *
     * @return array<string, true>
     */
    private function paramsStoredInProperties(ClassMethod $method): array
    {
        $stored = [];

        /** @var list<Assign> $assigns */
        $assigns = $this->finder->findInstanceOf($method->stmts ?? [], Assign::class);
        foreach ($assigns as $assign) {
            if ($assign->var instanceof PropertyFetch
                && $assign->var->var instanceof Variable
                && $assign->var->var->name === 'this'
                && $assign->expr instanceof Variable
                && is_string($assign->expr->name)) {
                $stored[$assign->expr->name] = true;
            }
        }

        return $stored;
    }
}
