<?php

namespace PHPNomad\PhpstanRules\Rules\Models;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassMethod>
 */
class ModelsNoArrayMethodsRule implements Rule
{
    private const FORBIDDEN_METHODS = ['toArray', 'fromArray'];

    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $reflection = $scope->getClassReflection();
        if ($reflection === null) {
            return [];
        }

        if ($this->resolver->resolve($reflection) !== ClassType::Model) {
            return [];
        }

        $methodName = $node->name->toString();
        if (in_array($methodName, self::FORBIDDEN_METHODS, true)) {
            return [
                RuleErrorBuilder::message(
                    sprintf(
                        'Models must not have "%s" methods. Use a separate adapter class instead.',
                        $methodName
                    )
                )
                    ->identifier('phpnomad.model.arrayMethod')
                    ->build(),
            ];
        }

        return [];
    }
}
