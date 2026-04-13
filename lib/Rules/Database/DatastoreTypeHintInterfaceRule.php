<?php

namespace PHPNomad\PhpstanRules\Rules\Database;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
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
class DatastoreTypeHintInterfaceRule implements Rule
{
    private const TABLE_CLASS = 'PHPNomad\Database\Abstracts\Table';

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

        if ($this->resolver->resolve($classReflection) === ClassType::Datastore) {
            return [];
        }

        if (!$classReflection->hasConstructor()) {
            return [];
        }

        $constructor = $classReflection->getConstructor();
        $variants = $constructor->getVariants();
        if (count($variants) === 0) {
            return [];
        }
        $parameters = $variants[0]->getParameters();
        $tableType = new ObjectType(self::TABLE_CLASS);

        $errors = [];

        foreach ($parameters as $param) {
            $paramType = $param->getType();

            if (!$tableType->isSuperTypeOf($paramType)->yes()) {
                continue;
            }

            $paramName = $param->getName();
            $line = $this->findParameterLine($originalNode, $paramName);

            $errors[] = RuleErrorBuilder::message(
                sprintf(
                    'Type-hint the Datastore interface instead of concrete Table subclasses. Found concrete type for parameter $%s.',
                    $paramName
                )
            )
                ->identifier('phpnomad.database.concreteTableHint')
                ->line($line)
                ->build();
        }

        return $errors;
    }

    private function findParameterLine(Class_ $classNode, string $paramName): int
    {
        $constructorNode = $classNode->getMethod('__construct');

        if ($constructorNode !== null) {
            foreach ($constructorNode->params as $param) {
                if ($param->var instanceof \PhpParser\Node\Expr\Variable && $param->var->name === $paramName) {
                    return $param->getStartLine();
                }
            }
        }

        return $classNode->getStartLine();
    }
}
