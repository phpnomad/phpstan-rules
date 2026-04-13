<?php

namespace PHPNomad\PhpstanRules\Rules\Initializers;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
class InitializerUseHasInterfacesRule implements Rule
{
    /**
     * @var list<array{string, string, string}>
     */
    private const REGISTRATION_PATTERNS = [
        ['PHPNomad\Events\Interfaces\EventStrategy', 'attach', 'HasListeners'],
        ['PHPNomad\Tasks\Interfaces\TaskStrategy', 'attach', 'HasTaskHandlers'],
    ];

    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();
        $calleeType = $scope->getType($node->var);

        $matchedPattern = null;
        foreach (self::REGISTRATION_PATTERNS as $pattern) {
            [$interfaceName, $patternMethod, $suggestedInterface] = $pattern;
            $objectType = new ObjectType($interfaceName);

            if ($objectType->isSuperTypeOf($calleeType)->yes() && $methodName === $patternMethod) {
                $matchedPattern = $pattern;
                break;
            }
        }

        if ($matchedPattern === null) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if (!$this->resolver->isInitializer($classReflection)) {
            return [];
        }

        foreach ($classReflection->getTraits(true) as $trait) {
            if ((string) $trait->getName() === 'PHPNomad\Loader\Traits\CanLoadInitializers') {
                return [];
            }
        }

        [$interfaceName, $patternMethod, $suggestedInterface] = $matchedPattern;

        return [
            RuleErrorBuilder::message(
                "Use the {$suggestedInterface} interface instead of manually calling {$interfaceName}::{$patternMethod}() in initializers."
            )
                ->identifier('phpnomad.initializer.useInterface')
                ->build(),
        ];
    }
}
