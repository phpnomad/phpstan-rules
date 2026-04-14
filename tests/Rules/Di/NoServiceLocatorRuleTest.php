<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di;

use PHPNomad\PhpstanRules\Rules\Di\NoServiceLocatorRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoServiceLocatorRule>
 */
class NoServiceLocatorRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoServiceLocatorRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testBusinessClassWithInstanceProviderViolation(): void
    {
        $this->analyse([__DIR__ . '/data/BusinessClassWithInstanceProvider.php'], [
            ['Avoid using Container::get() as a service locator in business classes. Use constructor injection instead.', 15],
        ]);
    }

    public function testBusinessClassWithCanSetContainerViolation(): void
    {
        $this->analyse([__DIR__ . '/data/BusinessClassWithCanSetContainer.php'], [
            ['Avoid using Container::get() as a service locator in business classes. Use constructor injection instead.', 14],
        ]);
    }

    public function testInitializerExempt(): void
    {
        $this->analyse([__DIR__ . '/data/InitializerWithInstanceProvider.php'], []);
    }

    public function testFacadeWithContainerGet(): void
    {
        $this->analyse([__DIR__ . '/data/FacadeWithContainerGet.php'], []);
    }

    public function testRegularClassNoContainerPasses(): void
    {
        $this->analyse([__DIR__ . '/data/RegularClassNoContainer.php'], []);
    }
}
