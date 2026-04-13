<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Controllers;

use PHPNomad\PhpstanRules\Rules\Controllers\ControllerMustSetStatusRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ControllerMustSetStatusRule>
 */
class ControllerMustSetStatusRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ControllerMustSetStatusRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testControllerWithoutStatusViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ControllerWithoutStatus.php'], [
            ['Controller getResponse() must explicitly set an HTTP status code via setStatus() or setError().', 15],
        ]);
    }

    public function testControllerWithSetStatusPasses(): void
    {
        $this->analyse([__DIR__ . '/data/ControllerWithStatus.php'], []);
    }

    public function testControllerWithSetErrorPasses(): void
    {
        $this->analyse([__DIR__ . '/data/ControllerWithError.php'], []);
    }

    public function testNonControllerIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/NonControllerWithGetResponse.php'], []);
    }
}
