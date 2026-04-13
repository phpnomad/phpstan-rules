<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\General;

use PHPNomad\PhpstanRules\Rules\General\NoGlobalKeywordRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoGlobalKeywordRule>
 */
class NoGlobalKeywordRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoGlobalKeywordRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testGlobalKeywordViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ClassWithGlobal.php'], [
            ['The "global" keyword must not be used. Use dependency injection instead.', 9],
        ]);
    }
}
