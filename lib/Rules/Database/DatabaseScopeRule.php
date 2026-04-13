<?php

namespace PHPNomad\PhpstanRules\Rules\Database;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
class DatabaseScopeRule implements Rule
{
    private const QUERY_BUILDER = 'PHPNomad\Database\Interfaces\QueryBuilder';
    private const CLAUSE_BUILDER = 'PHPNomad\Database\Interfaces\ClauseBuilder';
    private const QUERY_STRATEGY = 'PHPNomad\Database\Interfaces\QueryStrategy';

    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $queryBuilderType = new ObjectType(self::QUERY_BUILDER);
        $clauseBuilderType = new ObjectType(self::CLAUSE_BUILDER);
        $queryStrategyType = new ObjectType(self::QUERY_STRATEGY);

        if (!$queryBuilderType->isSuperTypeOf($callerType)->yes()
            && !$clauseBuilderType->isSuperTypeOf($callerType)->yes()
            && !$queryStrategyType->isSuperTypeOf($callerType)->yes()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) === ClassType::Datastore) {
            return [];
        }

        if ($this->resolver->isInitializer($classReflection)) {
            return [];
        }

        if ($classReflection->implementsInterface(self::QUERY_BUILDER)
            || $classReflection->implementsInterface(self::CLAUSE_BUILDER)
            || $classReflection->implementsInterface(self::QUERY_STRATEGY)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Database query operations (QueryBuilder/ClauseBuilder/QueryStrategy) should only be used inside Datastore classes.'
            )
                ->identifier('phpnomad.database.scope')
                ->build(),
        ];
    }
}
