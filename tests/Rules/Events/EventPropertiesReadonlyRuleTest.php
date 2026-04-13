<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events;

use PHPNomad\PhpstanRules\Rules\Events\EventPropertiesReadonlyRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<EventPropertiesReadonlyRule>
 */
class EventPropertiesReadonlyRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new EventPropertiesReadonlyRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testEventWithMutablePropertyViolation(): void
    {
        $this->analyse([__DIR__ . '/data/EventWithMutableProperty.php'], [
            ['Event promoted property "$status" should be declared readonly.', 11],
        ]);
    }

    public function testValidEventPasses(): void
    {
        $this->analyse([__DIR__ . '/data/ValidEvent.php'], []);
    }
}
