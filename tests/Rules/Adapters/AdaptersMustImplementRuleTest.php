<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Adapters;

use PHPNomad\PhpstanRules\Rules\Adapters\AdaptersMustImplementRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<AdaptersMustImplementRule>
 */
class AdaptersMustImplementRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new AdaptersMustImplementRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testAdapterWithoutInterfaceViolation(): void
    {
        $this->analyse([__DIR__ . '/data/AdapterWithoutInterface.php'], [
            ['Adapter classes must implement PHPNomad\Datastore\Interfaces\ModelAdapter.', 7],
        ]);
    }

    public function testValidAdapterPasses(): void
    {
        $this->analyse([__DIR__ . '/data/ValidAdapter.php'], []);
    }

    public function testMutationAdapterExempt(): void
    {
        $this->analyse([__DIR__ . '/data/MutationAdapterClass.php'], []);
    }

    public function testAbstractAdapterExempt(): void
    {
        $this->analyse([__DIR__ . '/data/AbstractAdapter.php'], []);
    }

    public function testRegularClassIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/RegularClass.php'], []);
    }
}
