<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Tasks;

use PHPNomad\PhpstanRules\Rules\Tasks\TaskDispatchViaStrategyRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<TaskDispatchViaStrategyRule>
 */
class TaskDispatchViaStrategyRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new TaskDispatchViaStrategyRule(new ClassTypeResolver());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testDirectHandleCallViolation(): void
    {
        $this->analyse([__DIR__ . '/data/ServiceCallingHandlerDirectly.php'], [
            ['Dispatch tasks via TaskStrategy::dispatch() instead of calling handle() directly.', 16],
        ]);
    }

    public function testTaskStrategyImplPasses(): void
    {
        $this->analyse([__DIR__ . '/data/TaskStrategyImpl.php'], []);
    }

    public function testTaskHandlerPasses(): void
    {
        $this->analyse([__DIR__ . '/data/AnotherTaskHandler.php'], []);
    }
}
