<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Initializers;

use PHPNomad\PhpstanRules\Rules\Initializers\InitializerUseHasInterfacesRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<InitializerUseHasInterfacesRule>
 */
class InitializerUseHasInterfacesRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new InitializerUseHasInterfacesRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testManualAttachInInitializerViolation(): void
    {
        $this->analyse([__DIR__ . '/data/InitializerWithManualAttach.php'], [
            ['Use the HasListeners interface instead of manually calling PHPNomad\Events\Interfaces\EventStrategy::attach() in initializers.', 16],
        ]);
    }

    public function testInitializerWithHasListenersPasses(): void
    {
        $this->analyse([__DIR__ . '/data/InitializerWithInterface.php'], []);
    }

    public function testNonInitializerIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/NonInitializerWithAttach.php'], []);
    }
}
