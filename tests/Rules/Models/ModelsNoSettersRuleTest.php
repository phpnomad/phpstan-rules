<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Models;

use PHPNomad\PhpstanRules\Rules\Models\ModelsNoSettersRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ModelsNoSettersRule>
 */
class ModelsNoSettersRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ModelsNoSettersRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testModelWithSetterViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ModelWithSetter.php'], [
            ['Models must not have setter methods. Found "setName".', 18],
        ]);
    }

    public function testFinalModelWithoutSetterPasses(): void
    {
        $this->analyse([__DIR__ . '/data/FinalModel.php'], []);
    }

    public function testRegularClassWithSetterIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/RegularClass.php'], []);
    }
}
