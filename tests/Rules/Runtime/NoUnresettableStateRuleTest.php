<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Runtime;

use PHPNomad\PhpstanRules\Collectors\ClassLifetimeCollector;
use PHPNomad\PhpstanRules\Collectors\FinallyRestoreCollector;
use PHPNomad\PhpstanRules\Collectors\InstancePropertyWriteCollector;
use PHPNomad\PhpstanRules\Collectors\InstantiationCollector;
use PHPNomad\PhpstanRules\Rules\Runtime\NoUnresettableStateRule;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoUnresettableStateRule>
 */
class NoUnresettableStateRuleTest extends RuleTestCase
{
    private const TIP = 'The container keeps one object for the life of the process, so in a long-running worker this value carries into the next request. Implement PHPNomad\Di\Interfaces\CanReset and clear it in reset(). If the value is the same for every request and bounded, keep it and add @phpstan-ignore with the reason.';

    /** @var list<string> */
    private array $exemptClasses = [];

    private bool $enabled = true;

    protected function getRule(): Rule
    {
        return new NoUnresettableStateRule();
    }

    protected function getCollectors(): array
    {
        $exemptions = new RuntimeStateExemptions(['*\Integration\*'], ['*-integration/*'], $this->exemptClasses);
        $roots = ['*Application', '*Bootstrapper'];

        return [
            new InstancePropertyWriteCollector(self::createReflectionProvider(), $this->enabled, ['PHPNomad\Di\Interfaces\InstanceProvider']),
            new ClassLifetimeCollector(
                $exemptions,
                new ClassTypeResolver(),
                $this->enabled,
                [
                    'PHPNomad\Datastore\Interfaces\DataModel',
                    'PHPNomad\Events\Interfaces\Event',
                    'PHPNomad\Http\Interfaces\Request',
                    'PHPNomad\Http\Interfaces\Response',
                    'Throwable',
                ],
                $roots,
                ['*Registry']
            ),
            new InstantiationCollector(new ClassTypeResolver(), true, $roots),
            new FinallyRestoreCollector($this->enabled),
        ];
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    /**
     * @return list<array{0: string, 1: int, 2: string}>
     */
    private function expectedForStateFixture(): array
    {
        $own = fn(string $class, string $property, int $line) => [
            sprintf('Fixture\Runtime\State\%s writes $%s outside its constructor and does not implement CanReset.', $class, $property),
            $line,
            self::TIP,
        ];

        return [
            $own('MemoService', 'memo', 16),
            $own('FactoryBuilt', 'current', 92),
            $own('RootBuilt', 'seen', 117),
            [
                'Fixture\Runtime\State\BaseCheck writes $seeded outside its constructor, and its subclass Fixture\Runtime\State\ConcreteCheck does not implement CanReset.',
                159,
                self::TIP,
            ],
            $own('UsesCollectsItems', 'items', 195),
            $own('CounterService', 'count', 230),
            $own('CounterService', 'map', 235),
            $own('CounterService', 'list', 241),
        ];
    }

    public function testFlagsLongLivedServicesThatKeepState(): void
    {
        // Passes: CanReset, constructor-only and readonly writes, classes that
        // ordinary code builds with new, models, exceptions, container
        // holders, initializers, composition roots, registries, values put
        // back in a finally block, and static properties.
        $this->analyse([__DIR__ . '/data/UnresettableState.php'], $this->expectedForStateFixture());
    }

    public function testPlatformNamespaceIsExempt(): void
    {
        $this->analyse([__DIR__ . '/data/Integration/StatefulPlatform.php'], []);
    }

    public function testExemptClassPasses(): void
    {
        $this->exemptClasses = ['Fixture\Runtime\State\MemoService', 'Fixture\Runtime\State\Counter*'];

        $expected = array_values(array_filter(
            $this->expectedForStateFixture(),
            static fn(array $error): bool => !str_contains($error[0], 'MemoService') && !str_contains($error[0], 'CounterService')
        ));

        $this->analyse([__DIR__ . '/data/UnresettableState.php'], $expected);
    }

    public function testDisabledReportsNothing(): void
    {
        $this->enabled = false;
        $this->analyse([__DIR__ . '/data/UnresettableState.php'], []);
    }
}
