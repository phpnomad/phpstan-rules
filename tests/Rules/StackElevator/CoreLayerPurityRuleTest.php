<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\StackElevator;

use PHPNomad\PhpstanRules\Rules\StackElevator\CoreLayerPurityRule;
use PHPNomad\PhpstanRules\Services\StackElevatorLayerResolver;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<CoreLayerPurityRule>
 */
class CoreLayerPurityRuleTest extends RuleTestCase
{
    private bool $enabled = true;

    /** @var list<string> */
    private array $excludeNamespaces = [];

    /** @var list<string> */
    private array $denylist = [];

    protected function getRule(): Rule
    {
        return new CoreLayerPurityRule(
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

    private static function serviceMessage(string $symbol): string
    {
        return sprintf(
            'Core layer must not depend on the Service layer: %s is Service-layer code. Stack Elevator: dependencies only point toward Core (Platform → Service → Core). Move the abstraction into Core or invert the dependency.',
            $symbol
        );
    }

    private static function platformMessage(string $symbol): string
    {
        return sprintf(
            'Core layer must not depend on the Platform layer: %s is Platform-layer code. Stack Elevator: dependencies only point toward Core (Platform → Service → Core). Define a Core contract and implement it in the Platform layer.',
            $symbol
        );
    }

    private static function denylistMessage(string $symbol): string
    {
        return sprintf(
            'Core layer must stay framework-agnostic: %s is denylisted for Core code by the Stack Elevator configuration (phpNomadStackElevator.coreDenylist). Wrap it behind a Core contract implemented in Service or Platform.',
            $symbol
        );
    }

    public function testCleanCoreHasNoErrors(): void
    {
        $this->analyse([__DIR__ . '/data/CleanCore.php'], []);
    }

    public function testCoreReferencingServiceIsFlagged(): void
    {
        $contactService = 'Novatorius\Fixture\Contacts\Service\ContactService';
        $formatter = 'Novatorius\Fixture\Contacts\Service\Helpers\Formatter';

        $this->analyse([__DIR__ . '/data/CoreUsesService.php'], [
            [self::serviceMessage($contactService), 5],
            [self::serviceMessage($contactService), 10],
            [self::serviceMessage($contactService), 13],
            [self::serviceMessage($formatter), 20],
            [self::serviceMessage($contactService), 21],
        ]);
    }

    public function testCoreReferencingPlatformIsFlagged(): void
    {
        $adapter = 'Novatorius\Fixture\Contacts\Platform\WordPressContactAdapter';
        $optionStore = 'Novatorius\Fixture\WordPress\OptionStore';
        $stripeClient = 'Novatorius\Fixture\Integration\Stripe\Client';

        $this->analyse([__DIR__ . '/data/CoreUsesPlatform.php'], [
            [self::platformMessage($adapter), 5],
            [self::platformMessage($optionStore), 6],
            [self::platformMessage($optionStore), 12],
            [self::platformMessage($adapter), 13],
            [self::platformMessage($stripeClient), 14],
        ]);
    }

    public function testServiceLayerFilesAreIgnoredByCoreRule(): void
    {
        $this->analyse([__DIR__ . '/data/ServiceUsesCore.php'], []);
        $this->analyse([__DIR__ . '/data/ServiceUsesPlatform.php'], []);
    }

    public function testExcludedNamespaceIsGrandfathered(): void
    {
        $this->excludeNamespaces = ['Novatorius\Fixture\Contacts\Core'];

        $this->analyse([__DIR__ . '/data/CoreUsesService.php'], []);
    }

    public function testThirdPartySymbolsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/data/CoreUsesThirdParty.php'], []);
    }

    public function testDenylistedThirdPartySymbolsAreFlagged(): void
    {
        $this->denylist = ['Symfony\Component\HttpFoundation'];

        $request = 'Symfony\Component\HttpFoundation\Request';

        $this->analyse([__DIR__ . '/data/CoreUsesThirdParty.php'], [
            [self::denylistMessage($request), 5],
            [self::denylistMessage($request), 10],
        ]);
    }

    public function testLastLayerSegmentDeterminesTheLayer(): void
    {
        $sendEmail = 'Novatorius\Fixture\Platform\Actions\SendEmail';

        $this->analyse([__DIR__ . '/data/PlatformDomainCore.php'], [
            [self::platformMessage($sendEmail), 6],
            [self::platformMessage($sendEmail), 12],
        ]);
    }

    public function testDisabledRuleReportsNothing(): void
    {
        $this->enabled = false;

        $this->analyse([__DIR__ . '/data/CoreUsesService.php'], []);
    }
}
