<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Database;

use PHPNomad\PhpstanRules\Rules\Database\DatastoreTypeHintInterfaceRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<DatastoreTypeHintInterfaceRule>
 */
class DatastoreTypeHintInterfaceRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new DatastoreTypeHintInterfaceRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testConcreteTableParamViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ConcreteTable.php', __DIR__ . '/data/ServiceWithTableParam.php'], [
            ['Type-hint the Datastore interface instead of concrete Table subclasses. Found concrete type for parameter $table.', 6],
        ]);
    }

    public function testDatastoreInterfaceParamPasses(): void
    {
        $this->analyse([__DIR__ . '/data/ServiceWithDatastoreParam.php'], []);
    }

    public function testDatastoreClassExempt(): void
    {
        $this->analyse([__DIR__ . '/data/AnotherConcreteTable.php', __DIR__ . '/data/DatastoreWithTableParam.php'], []);
    }
}
