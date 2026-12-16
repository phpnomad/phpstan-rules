<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use PHPNomad\PhpstanRules\Services\HttpMessageTypes;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags code above the platform layer that depends on a concrete Request or
 * Response class: an instanceof check, or a parameter or property type.
 *
 * In a long-running worker the platform binds Request and Response to
 * pass-through objects that follow the request in progress. A pass-through
 * is not an instance of the app's own Request or Response class, so an
 * instanceof check quietly turns false, and a parameter typed with the
 * concrete class throws a TypeError. Code that depends on the
 * PHPNomad\Http\Interfaces types works in every runtime.
 *
 * Request and Response implementations may name their own classes.
 *
 * @implements Rule<Node>
 */
class NoConcreteHttpMessageRule implements Rule
{
    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private HttpMessageTypes $messages,
        private bool $enabled = true
    ) {
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled) {
            return [];
        }

        if (!$node instanceof Instanceof_ && !$node instanceof FunctionLike && !$node instanceof Property) {
            return [];
        }

        $classReflection = $scope->isInClass() ? $scope->getClassReflection() : null;
        if ($classReflection !== null && $this->messages->isMessageClass($classReflection)) {
            return [];
        }

        if ($this->exemptions->isExempt($classReflection?->getName(), $scope->getNamespace() ?? '', $scope->getFile())) {
            return [];
        }

        $errors = [];

        if ($node instanceof Instanceof_) {
            if ($node->class instanceof Name) {
                $class = $scope->resolveName($node->class);
                if ($this->messages->isConcreteMessageClass($class)) {
                    $errors[] = $this->error(
                        sprintf('instanceof %s is false for the pass-through Request and Response a long-running worker binds.', $class),
                        $node->getStartLine()
                    );
                }
            }

            return $errors;
        }

        if ($node instanceof FunctionLike) {
            foreach ($node->getParams() as $param) {
                foreach ($this->concreteNames($param->type, $scope) as $class) {
                    $errors[] = $this->error(
                        sprintf('Parameter typed as %s rejects the pass-through Request and Response a long-running worker binds.', $class),
                        $param->getStartLine()
                    );
                }
            }

            return $errors;
        }

        foreach ($this->concreteNames($node->type, $scope) as $class) {
            $errors[] = $this->error(
                sprintf('Property typed as %s cannot hold the pass-through Request and Response a long-running worker binds.', $class),
                $node->getStartLine()
            );
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function concreteNames(Identifier|Name|ComplexType|null $type, Scope $scope): array
    {
        if ($type === null || $type instanceof Identifier) {
            return [];
        }

        if ($type instanceof NullableType) {
            return $this->concreteNames($type->type, $scope);
        }

        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            $names = [];
            foreach ($type->types as $inner) {
                array_push($names, ...$this->concreteNames($inner, $scope));
            }

            return $names;
        }

        if (!$type instanceof Name) {
            return [];
        }

        $class = $scope->resolveName($type);

        return $this->messages->isConcreteMessageClass($class) ? [$class] : [];
    }

    private function error(string $message, int $line): \PHPStan\Rules\IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier('phpnomad.runtime.concreteHttpMessage')
            ->line($line)
            ->tip('Depend on PHPNomad\Http\Interfaces\Request or Response. Calling getResponse() on the Response interface reaches the object underneath when you must.')
            ->build();
    }
}
