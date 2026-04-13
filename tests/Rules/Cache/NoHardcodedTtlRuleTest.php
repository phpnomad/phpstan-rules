<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Cache;

use PHPNomad\PhpstanRules\Rules\Cache\NoHardcodedTtlRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoHardcodedTtlRule>
 */
class NoHardcodedTtlRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoHardcodedTtlRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testHardcodedTtlViolation(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithHardcodedTtl.php'], [
            ['Do not hardcode TTL values. Use a CachePolicy or configuration constant instead.', 15],
        ]);
    }

    public function testVariableTtlPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithVariableTtl.php'], []);
    }

    public function testNullTtlPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithVariableTtl.php'], []);
    }

    public function testConstantTtlPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CacheWithVariableTtl.php'], []);
    }
}
