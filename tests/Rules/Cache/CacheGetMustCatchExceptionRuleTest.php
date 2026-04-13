<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache;

use PHPNomad\PhpstanRules\Rules\Cache\CacheGetMustCatchExceptionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<CacheGetMustCatchExceptionRule>
 */
class CacheGetMustCatchExceptionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new CacheGetMustCatchExceptionRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testCacheGetInBusinessClassWarns(): void
    {
        $this->analyse([__DIR__ . '/data/BusinessClassCallingCacheGet.php'], [
            [
                'CacheStrategy::get() throws CachedItemNotFoundException. Ensure this call is wrapped in a try/catch.',
                15,
                'Catch CachedItemNotFoundException or use the Cache facade\'s load() method instead.',
            ],
        ]);
    }

    public function testCacheStrategyImplPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CacheStrategyCallingGet.php'], []);
    }

    public function testFacadePasses(): void
    {
        $this->analyse([__DIR__ . '/data/FacadeCallingCacheGet.php'], []);
    }
}
