<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Rules\Runtime\NoLifecycleFunctionRule;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoLifecycleFunctionRule>
 */
class NoLifecycleFunctionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoLifecycleFunctionRule(
            new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], []),
            true,
            ['register_shutdown_function', 'fastcgi_finish_request', 'frankenphp_finish_request']
        );
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsProcessFunctionsAboveThePlatform(): void
    {
        $message = fn(string $function) => sprintf(
            '%s() acts on the PHP process, not the request, and must not be called outside the platform layer.',
            $function
        );

        // function_exists() and strlen() pass.
        $this->analyse([__DIR__ . '/data/LifecycleFunctions.php'], [
            [
                $message('register_shutdown_function'),
                9,
                'In a long-running worker a shutdown function runs when the worker stops, not when the request ends. Queue the work in a CanReset service and let the platform run it after each response.',
            ],
            [
                $message('fastcgi_finish_request'),
                15,
                'This function belongs to one server API. Let the platform layer finish the response.',
            ],
        ]);
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/StatefulPlatform.php'], []);
    }
}
