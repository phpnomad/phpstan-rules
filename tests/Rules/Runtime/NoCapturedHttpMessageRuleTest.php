<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Collectors\CapturedHttpMessageCollector;
use PHPNomad\PhpstanRules\Collectors\InstantiationCollector;
use PHPNomad\PhpstanRules\Rules\Runtime\NoCapturedHttpMessageRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPNomad\PhpstanRules\Services\HttpMessageTypes;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoCapturedHttpMessageRule>
 */
class NoCapturedHttpMessageRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoCapturedHttpMessageRule();
    }

    protected function getCollectors(): array
    {
        return [
            new CapturedHttpMessageCollector(
                new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], []),
                new HttpMessageTypes(self::createReflectionProvider()),
                new ClassTypeResolver()
            ),
            new InstantiationCollector(new ClassTypeResolver(), true, ['*Application']),
        ];
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsServicesThatKeepARequestOrResponse(): void
    {
        $error = fn(string $class, string $kind, int $line) => [
            sprintf(
                'Fixture\Runtime\Captured\%s keeps the %s from its constructor in a property. If the container builds it during boot, every request in a long-running worker shares that %s.',
                $class,
                $kind,
                $kind
            ),
            $line,
            sprintf(
                'Take the %s as a method argument, or read it when the request is handled. Controllers are exempt because the router builds them at dispatch time.',
                $kind
            ),
        ];

        // Passes: a constructor that only reads the Response, a controller,
        // a class with no message parameter, and a context that ordinary
        // code builds with new for one request.
        $this->analyse([__DIR__ . '/data/CapturedMessages.php'], [
            $error('BootStrategy', 'Response', 13),
            $error('AssignedStrategy', 'Request', 23),
            $error('ConcreteCapture', 'Response', 31),
        ]);
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/StatefulPlatform.php'], []);
    }
}
