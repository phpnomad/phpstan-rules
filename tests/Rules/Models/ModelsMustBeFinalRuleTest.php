<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Models;

use PHPNomad\PhpstanRules\Rules\Models\ModelsMustBeFinalRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ModelsMustBeFinalRule>
 */
class ModelsMustBeFinalRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ModelsMustBeFinalRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testNonFinalModelViolation(): void
    {
        $this->analyse([__DIR__ . '/data/NonFinalModel.php'], [
            ['Models must be declared final.', 7],
        ]);
    }

    public function testFinalModelPasses(): void
    {
        $this->analyse([__DIR__ . '/data/FinalModel.php'], []);
    }

    public function testRegularClassIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/RegularClass.php'], []);
    }
}
