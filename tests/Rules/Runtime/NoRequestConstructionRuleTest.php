<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Rules\Runtime\NoRequestConstructionRule;
use PHPNomad\PhpstanRules\Services\HttpMessageTypes;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoRequestConstructionRule>
 */
class NoRequestConstructionRuleTest extends RuleTestCase
{
    private const TIP = 'Inject PHPNomad\Http\Interfaces\Request or take it as an argument. The platform builds the request for each request.';

    protected function getRule(): Rule
    {
        return new NoRequestConstructionRule(
            new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], []),
            new HttpMessageTypes(self::createReflectionProvider())
        );
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsRequestsBuiltAboveThePlatform(): void
    {
        // "new NotARequest()" and "fromArray()" pass.
        $this->analyse([__DIR__ . '/data/RequestConstruction.php'], [
            [
                'Call to Fixture\Runtime\Http\AppRequest::fromGlobals() builds a request from the globals outside the platform layer.',
                11,
                self::TIP,
            ],
            [
                'new Fixture\Runtime\Http\AppRequest builds a request outside the platform layer.',
                12,
                self::TIP,
            ],
            [
                'Call to Fixture\Runtime\Construction\ServerRequestFactory::createFromGlobals() builds a request from the globals outside the platform layer.',
                13,
                self::TIP,
            ],
        ]);
    }

    public function testEntryScriptsMayBuildTheRequest(): void
    {
        $this->analyse([__DIR__ . '/data/RequestScript.php'], []);
    }

    public function testRequestImplementationMayBuildItself(): void
    {
        $this->analyse([__DIR__ . '/data/Http/Messages.php'], []);
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/StatefulPlatform.php'], []);
    }
}
