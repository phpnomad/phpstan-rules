<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Rules\General\NoGlobalKeywordRule;
use PHPNomad\PhpstanRules\Rules\Runtime\NoRequestGlobalsRule;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoRequestGlobalsRule>
 */
class NoRequestGlobalsRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $exemptClasses = [];

    private function exemptions(): RuntimeStateExemptions
    {
        return new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], $this->exemptClasses);
    }

    protected function getRule(): Rule
    {
        return new NoRequestGlobalsRule($this->exemptions());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsSuperglobalsAndGlobalsArray(): void
    {
        $tip = 'Read the current request through the PHPNomad Request interface instead.';
        $message = fn(string $name) => sprintf(
            'Request superglobal $%s must not be used outside the platform layer. A long-running worker shares it between requests.',
            $name
        );

        $this->analyse([__DIR__ . '/data/Globals.php'], [
            [$message('_SERVER'), 9, $tip],
            [$message('_GET'), 10, $tip],
            [$message('_POST'), 11, $tip],
            [$message('_COOKIE'), 12, $tip],
            [$message('_FILES'), 13, $tip],
            [$message('_REQUEST'), 14, $tip],
            [$message('_SESSION'), 15, $tip],
            [
                '$GLOBALS must not be used outside the platform layer. It holds state that outlives a request in a long-running worker.',
                16,
                'Inject the value, or hold it in an object the container manages and implement CanReset.',
            ],
        ]);
    }

    public function testCleanCodePasses(): void
    {
        $this->analyse([__DIR__ . '/data/CleanRequest.php'], []);
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/WorkerLoop.php'], []);
    }

    public function testExemptClassPasses(): void
    {
        $this->exemptClasses = ['Fixture\Runtime\ExemptedByName'];
        $this->analyse([__DIR__ . '/data/ExemptClass.php'], []);
    }

    public function testGlobalKeywordRuleHonorsPlatformExemption(): void
    {
        $rule = new NoGlobalKeywordRule($this->exemptions());
        $this->assertSame([], $this->runRule($rule, __DIR__ . '/data/Integration/WorkerLoop.php'));
        $this->assertCount(1, $this->runRule($rule, __DIR__ . '/data/Globals.php'));
    }

    /**
     * @return list<string>
     */
    private function runRule(Rule $rule, string $file): array
    {
        $tester = new class ($rule) extends RuleTestCase {
            public function __construct(private Rule $ruleUnderTest)
            {
                parent::__construct('run');
            }

            protected function getRule(): Rule
            {
                return $this->ruleUnderTest;
            }

            public static function getAdditionalConfigFiles(): array
            {
                return [__DIR__ . '/../../phpstan.neon'];
            }

            /** @return list<string> */
            public function messages(string $file): array
            {
                $messages = [];
                foreach (self::getContainer()->getByType(\PHPStan\Analyser\Analyser::class)->analyse([$file])->getUnorderedErrors() as $error) {
                    $messages[] = $error->getMessage();
                }

                return $messages;
            }
        };

        return $tester->messages($file);
    }
}
