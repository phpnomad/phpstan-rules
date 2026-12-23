<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\StackElevator;

use PHPNomad\PhpstanRules\Rules\StackElevator\ServiceLayerPurityRule;
use PHPNomad\PhpstanRules\Services\StackElevatorLayerResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ServiceLayerPurityRule>
 */
class ServiceLayerPurityRuleTest extends RuleTestCase
{
    private bool $enabled = true;

    /** @var list<string> */
    private array $excludeNamespaces = [];

    /** @var list<string> */
    private array $denylist = [];

    protected function getRule(): Rule
    {
        return new ServiceLayerPurityRule(
            new StackElevatorLayerResolver(
                namespaceRoots: ['Novatorius', 'PHPNomad'],
                coreSegments: ['Core'],
                serviceSegments: ['Service'],
                platformSegments: ['Platform', 'WordPress', 'Integration'],
                excludeNamespaces: $this->excludeNamespaces
            ),
            enabled: $this->enabled,
            denylist: $this->denylist
        );
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../phpstan.neon'];
    }

    private static function platformMessage(string $symbol): string
    {
        return sprintf(
            'Service layer must not depend on the Platform layer: %s is Platform-layer code. Stack Elevator: dependencies only point toward Core (Platform → Service → Core). Define a Core contract and let the Platform layer implement it.',
            $symbol
        );
    }

    public function testServiceReferencingCoreIsAllowed(): void
    {
        $this->analyse([__DIR__ . '/data/ServiceUsesCore.php'], []);
    }

    public function testServiceReferencingPlatformIsFlagged(): void
    {
        $adapter = 'Novatorius\Fixture\Contacts\Platform\WordPressContactAdapter';
        $optionStore = 'Novatorius\Fixture\WordPress\OptionStore';

        $this->analyse([__DIR__ . '/data/ServiceUsesPlatform.php'], [
            [self::platformMessage($adapter), 5],
            [self::platformMessage($adapter), 11],
            [self::platformMessage($optionStore), 12],
        ]);
    }

    public function testCoreLayerFilesAreIgnoredByServiceRule(): void
    {
        $this->analyse([__DIR__ . '/data/CoreUsesService.php'], []);
        $this->analyse([__DIR__ . '/data/CoreUsesPlatform.php'], []);
    }

    public function testExcludedNamespaceIsGrandfathered(): void
    {
        $this->excludeNamespaces = ['Novatorius\Fixture\Contacts\Service'];

        $this->analyse([__DIR__ . '/data/ServiceUsesPlatform.php'], []);
    }

    public function testDisabledRuleReportsNothing(): void
    {
        $this->enabled = false;

        $this->analyse([__DIR__ . '/data/ServiceUsesPlatform.php'], []);
    }
}
