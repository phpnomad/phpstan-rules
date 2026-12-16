<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Collectors\StaticPropertyDeclarationCollector;
use PHPNomad\PhpstanRules\Collectors\StaticPropertyWriteCollector;
use PHPNomad\PhpstanRules\Rules\Runtime\NoMutableStaticPropertyRule;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoMutableStaticPropertyRule>
 */
class NoMutableStaticPropertyRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $exemptClasses = [];

    protected function getRule(): Rule
    {
        return new NoMutableStaticPropertyRule();
    }

    protected function getCollectors(): array
    {
        return [
            new StaticPropertyDeclarationCollector(
                new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], $this->exemptClasses),
                true,
                ['PHPNomad\Di\Interfaces\InstanceProvider']
            ),
            new StaticPropertyWriteCollector(self::createReflectionProvider()),
        ];
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    public function testFlagsEveryKindOfWrite(): void
    {
        $tip = fn(string $file, int $line) => sprintf(
            'First write is in %s on line %d. A long-running worker keeps this value between requests. Hold the state in an object the container manages and implement CanReset.',
            $file,
            $line
        );

        $this->analyse([__DIR__ . '/data/MutableStatics.php'], [
            ['Static property Fixture\Runtime\Counter::$count is written after its declaration.', 7, $tip('MutableStatics.php', 19)],
            ['Static property Fixture\Runtime\Counter::$items is written after its declaration.', 8, $tip('MutableStatics.php', 24)],
            ['Static property Fixture\Runtime\Counter::$cache is written after its declaration.', 9, $tip('MutableStatics.php', 29)],
            ['Static property Fixture\Runtime\Counter::$name is written after its declaration.', 10, $tip('MutableStatics.php', 36)],
            ['Static property Fixture\Runtime\Counter::$byRef is written after its declaration.', 11, $tip('MutableStatics.php', 41)],
            ['Static property Fixture\Runtime\Counter::$list is written after its declaration.', 13, $tip('MutableStatics.php', 51)],
            ['Static property Fixture\Runtime\Counter::$unsetMe is written after its declaration.', 14, $tip('MutableStatics.php', 56)],
            ['Static property Fixture\Runtime\Counter::$down is written after its declaration.', 15, $tip('MutableStatics.php', 57)],
        ]);
    }

    public function testTraitStaticPropertyIsFlaggedOncePerTrait(): void
    {
        $this->analyse([__DIR__ . '/data/TraitStatics.php'], [
            [
                'Static property Fixture\Runtime\SharedState::$registry is written after its declaration.',
                7,
                'First write is in TraitStatics.php on line 11. A long-running worker keeps this value between requests. Hold the state in an object the container manages and implement CanReset.',
            ],
        ]);
    }

    public function testStaticsThatAreNeverWrittenPass(): void
    {
        $this->analyse([__DIR__ . '/data/StaticsNeverWritten.php'], []);
    }

    public function testContainerHoldersPass(): void
    {
        $this->analyse([__DIR__ . '/data/ContainerHolders.php'], []);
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

    public function testNonExemptClassFails(): void
    {
        $this->analyse([__DIR__ . '/data/ExemptClass.php'], [
            [
                'Static property Fixture\Runtime\ExemptedByName::$n is written after its declaration.',
                7,
                'First write is in ExemptClass.php on line 12. A long-running worker keeps this value between requests. Hold the state in an object the container manages and implement CanReset.',
            ],
        ]);
    }
}
