<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events;

use PHPNomad\PhpstanRules\Rules\Events\EventsMustBeFinalRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<EventsMustBeFinalRule>
 */
class EventsMustBeFinalRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new EventsMustBeFinalRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testNonFinalEventViolation(): void
    {
        $this->analyse([__DIR__ . '/data/NonFinalEvent.php'], [
            ['Event classes should be declared final.', 7],
        ]);
    }

    public function testFinalEventPasses(): void
    {
        $this->analyse([__DIR__ . '/data/ValidEvent.php'], []);
    }
}
