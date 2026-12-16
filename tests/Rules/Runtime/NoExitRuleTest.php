<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Rules\Runtime\NoExitRule;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoExitRule>
 */
class NoExitRuleTest extends RuleTestCase
{
    private const TIP = 'Return a Response. After streaming a body yourself, return a Response that knows the body was sent.';

    private bool $enabled = true;

    protected function getRule(): Rule
    {
        return new NoExitRule(new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], []), $this->enabled);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsExitAndDieInClasses(): void
    {
        $message = fn(string $kind) => sprintf(
            '%s must not be called outside the platform layer. In a long-running worker it stops the worker, not just the request.',
            $kind
        );

        // The helper function outside the class passes.
        $this->analyse([__DIR__ . '/data/Exits.php'], [
            [$message('exit'), 10, self::TIP],
            [$message('die'), 15, self::TIP],
            [$message('exit'), 21, self::TIP],
        ]);
    }

    public function testScriptsMayExit(): void
    {
        $this->analyse([__DIR__ . '/data/ExitScript.php'], []);
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/StatefulPlatform.php'], []);
    }

    public function testDisabledReportsNothing(): void
    {
        $this->enabled = false;
        $this->analyse([__DIR__ . '/data/Exits.php'], []);
    }
}
