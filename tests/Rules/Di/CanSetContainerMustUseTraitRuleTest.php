<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Di;

use PHPNomad\PhpstanRules\Rules\Di\CanSetContainerMustUseTraitRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<CanSetContainerMustUseTraitRule>
 */
class CanSetContainerMustUseTraitRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new CanSetContainerMustUseTraitRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testCanSetContainerWithoutTraitViolation(): void
    {
        $this->analyse([__DIR__ . '/data/CanSetContainerWithoutTrait.php'], [
            ['Classes implementing CanSetContainer must use the HasSettableContainer trait.', 8],
        ]);
    }

    public function testCanSetContainerWithTraitPasses(): void
    {
        $this->analyse([__DIR__ . '/data/CanSetContainerWithTrait.php'], []);
    }

    public function testAbstractCanSetContainerExempt(): void
    {
        $this->analyse([__DIR__ . '/data/AbstractCanSetContainer.php'], []);
    }

    public function testRegularClassIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/RegularDiClass.php'], []);
    }
}
