<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Models;

use PHPNomad\PhpstanRules\Rules\Models\ModelsNoArrayMethodsRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ModelsNoArrayMethodsRule>
 */
class ModelsNoArrayMethodsRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ModelsNoArrayMethodsRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testModelWithArrayMethodsViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ModelWithArrayMethods.php'], [
            ['Models must not have "toArray" methods. Use a separate adapter class instead.', 15],
            ['Models must not have "fromArray" methods. Use a separate adapter class instead.', 20],
        ]);
    }

    public function testFinalModelWithoutArrayMethodsPasses(): void
    {
        $this->analyse([__DIR__ . '/data/FinalModel.php'], []);
    }

    public function testRegularClassWithArrayMethodsIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/RegularClass.php'], []);
    }
}
