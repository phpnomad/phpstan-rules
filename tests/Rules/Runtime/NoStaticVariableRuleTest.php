<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Rules\Runtime\NoStaticVariableRule;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoStaticVariableRule>
 */
class NoStaticVariableRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $exemptClasses = [];

    protected function getRule(): Rule
    {
        return new NoStaticVariableRule(
            new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], $this->exemptClasses)
        );
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsStaticVariablesInMethodsAndFunctions(): void
    {
        $tip = 'Hold the state in an object the container manages and implement CanReset.';
        $message = fn(string $name) => sprintf(
            'Static variable %s keeps its value between calls, and in a long-running worker between requests.',
            $name
        );

        $this->analyse([__DIR__ . '/data/StaticVariables.php'], [
            [$message('$cached'), 9, $tip],
            [$message('$other'), 9, $tip],
            [$message('$calls'), 22, $tip],
        ]);
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/WorkerLoop.php'], []);
    }

    public function testExemptClassPasses(): void
    {
        $this->exemptClasses = ['Fixture\Runtime\Exempted*'];
        $this->analyse([__DIR__ . '/data/ExemptClass.php'], []);
    }
}
