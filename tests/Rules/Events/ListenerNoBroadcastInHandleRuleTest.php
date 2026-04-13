<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events;

use PHPNomad\PhpstanRules\Rules\Events\ListenerNoBroadcastInHandleRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ListenerNoBroadcastInHandleRule>
 */
class ListenerNoBroadcastInHandleRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ListenerNoBroadcastInHandleRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testBroadcastInHandleViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ListenerBroadcastingInHandle.php'], [
            ['Listeners must not broadcast events from within their handle() method to avoid infinite loops.', 17],
        ]);
    }

    public function testBroadcastInOtherMethodPasses(): void
    {
        $this->analyse([__DIR__ . '/data/ListenerBroadcastingElsewhere.php'], []);
    }

    public function testNonListenerBroadcastPasses(): void
    {
        $this->analyse([__DIR__ . '/data/NonListenerBroadcasting.php'], []);
    }
}
