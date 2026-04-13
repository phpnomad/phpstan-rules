<?php

namespace PHPNomad\PhpstanRules\Rules\Events;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPNomad\PhpstanRules\Enums\ClassType;
use PHPNomad\PhpstanRules\Services\ClassTypeResolver;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
class EventPropertiesReadonlyRule implements Rule
{
    public function __construct(private ClassTypeResolver $resolver)
    {
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();
        $originalNode = $node->getOriginalNode();
        if (!$originalNode instanceof Class_) {
            return [];
        }

        if ($this->resolver->resolve($classReflection) !== ClassType::Event) {
            return [];
        }

        $errors = [];

        foreach ($originalNode->getProperties() as $property) {
            if ($property->isReadonly()) {
                continue;
            }

            foreach ($property->props as $prop) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'Event property "$%s" should be declared readonly.',
                        $prop->name->toString()
                    )
                )
                    ->identifier('phpnomad.event.notReadonly')
                    ->line($property->getStartLine())
                    ->build();
            }
        }

        $constructor = $originalNode->getMethod('__construct');
        if ($constructor !== null) {
            foreach ($constructor->params as $param) {
                if ($param->flags === 0) {
                    continue;
                }

                if ($param->isReadonly()) {
                    continue;
                }

                $paramName = $param->var instanceof Node\Expr\Variable && is_string($param->var->name)
                    ? $param->var->name
                    : '?';

                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'Event promoted property "$%s" should be declared readonly.',
                        $paramName
                    )
                )
                    ->identifier('phpnomad.event.notReadonly')
                    ->line($param->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }
}
