<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache;

use PHPNomad\PhpstanRules\Rules\Cache\CacheKeyViaInterfaceRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<CacheKeyViaInterfaceRule>
 */
class CacheKeyViaInterfaceRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new CacheKeyViaInterfaceRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testConcatKeyViolation(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithConcatKey.php'], [
            ['Use HasCacheKey interface for cache key generation instead of string concatenation.', 15],
            ['Use HasCacheKey interface for cache key generation instead of string concatenation.', 16],
        ]);
    }

    public function testInterpolatedKeyViolation(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithInterpolatedKey.php'], [
            ['Use HasCacheKey interface for cache key generation instead of string concatenation.', 15],
        ]);
    }

    public function testVariableKeyPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithVariableKey.php'], []);
    }

    public function testStringLiteralKeyPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithVariableKey.php'], []);
    }
}
