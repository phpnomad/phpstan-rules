<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database;

use PHPNomad\PhpstanRules\Rules\Database\NoRawSqlRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoRawSqlRule>
 */
class NoRawSqlRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoRawSqlRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testRawSqlViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ClassWithRawSql.php'], [
            ['Raw SQL detected. Use PHPNomad datastore patterns instead of writing SQL directly.', 9],
            ['Raw SQL detected. Use PHPNomad datastore patterns instead of writing SQL directly.', 15],
        ]);
    }
}
