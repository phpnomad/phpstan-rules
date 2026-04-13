<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database;

use PHPNomad\PhpstanRules\Rules\Database\DatabaseScopeRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<DatabaseScopeRule>
 */
class DatabaseScopeRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new DatabaseScopeRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testBusinessClassWithQueryBuilderViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ServiceWithQueryBuilder.php'], [
            ['Database query operations (QueryBuilder/ClauseBuilder/QueryStrategy) should only be used inside Datastore classes.', 15],
        ]);
    }

    public function testDatastoreWithQueryBuilderPasses(): void
    {
        $this->analyse([__DIR__ . '/data/DatastoreWithQueryBuilder.php'], []);
    }

    public function testQueryStrategyImplPasses(): void
    {
        $this->analyse([__DIR__ . '/data/QueryStrategyImpl.php'], []);
    }
}
