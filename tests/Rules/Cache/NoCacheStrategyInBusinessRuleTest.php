<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache;

use PHPNomad\PhpstanRules\Rules\Cache\NoCacheStrategyInBusinessRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoCacheStrategyInBusinessRule>
 */
class NoCacheStrategyInBusinessRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoCacheStrategyInBusinessRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testBusinessClassWithCacheStrategyViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ServiceWithCacheStrategy.php'], [
            ['Use CacheableService or a Facade instead of injecting CacheStrategy directly.', 9],
        ]);
    }

    public function testFacadeWithCacheStrategyPasses(): void
    {
        $this->analyse([__DIR__ . '/data/FacadeWithCacheStrategy.php'], []);
    }

    public function testCacheStrategyImplPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CacheStrategyImpl.php'], []);
    }

    public function testInitializerWithCacheStrategyPasses(): void
    {
        $this->analyse([__DIR__ . '/data/InitializerWithCacheStrategy.php'], []);
    }
}
