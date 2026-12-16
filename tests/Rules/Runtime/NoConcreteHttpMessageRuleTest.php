<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Rules\Runtime\NoConcreteHttpMessageRule;
use PHPNomad\PhpstanRules\Services\HttpMessageTypes;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoConcreteHttpMessageRule>
 */
class NoConcreteHttpMessageRuleTest extends RuleTestCase
{
    private const TIP = 'Depend on PHPNomad\Http\Interfaces\Request or Response. Calling getResponse() on the Response interface reaches the object underneath when you must.';

    protected function getRule(): Rule
    {
        return new NoConcreteHttpMessageRule(
            new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], []),
            new HttpMessageTypes(self::createReflectionProvider())
        );
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsConcreteRequestAndResponseTypes(): void
    {
        // Functions and closures count too. Passes: the interface as a
        // property type, a parameter type and an instanceof target, and a
        // union with the interface.
        $this->analyse([__DIR__ . '/data/ConcreteMessages.php'], [
            [
                'Property typed as Fixture\Runtime\Http\AppResponse cannot hold the pass-through Request and Response a long-running worker binds.',
                11,
                self::TIP,
            ],
            [
                'Parameter typed as Fixture\Runtime\Http\AppResponse rejects the pass-through Request and Response a long-running worker binds.',
                14,
                self::TIP,
            ],
            [
                'Parameter typed as Fixture\Runtime\Http\AppRequest rejects the pass-through Request and Response a long-running worker binds.',
                14,
                self::TIP,
            ],
            [
                'instanceof Fixture\Runtime\Http\AppResponse is false for the pass-through Request and Response a long-running worker binds.',
                20,
                self::TIP,
            ],
            [
                'Parameter typed as Fixture\Runtime\Http\AppResponse rejects the pass-through Request and Response a long-running worker binds.',
                24,
                self::TIP,
            ],
            [
                'Parameter typed as Fixture\Runtime\Http\AppResponse rejects the pass-through Request and Response a long-running worker binds.',
                28,
                self::TIP,
            ],
        ]);
    }

    public function testImplementationsMayNameThemselves(): void
    {
        $this->analyse([__DIR__ . '/data/Http/Messages.php'], []);
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/StatefulPlatform.php'], []);
    }
}
