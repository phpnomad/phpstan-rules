<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPNomad\PhpstanRules\Services\HttpMessageTypes;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags code above the platform layer that builds its own request: a call to
 * fromGlobals() or createFromGlobals() on any class, or "new" of a class that
 * implements PHPNomad's Request.
 *
 * The platform builds the request for each request and binds it in the
 * container, and middleware may have shaped it, for example by setting the
 * authenticated user. A request built from the globals skips all of that and
 * ties the code to one runtime. A Request implementation may build itself,
 * for example in its own fromGlobals(). Code outside a class, such as a front
 * controller or a worker entry file that hands the platform its request
 * factory, is where the request starts, so it passes too.
 *
 * @implements Rule<Node\Expr>
 */
class NoRequestConstructionRule implements Rule
{
    private const GLOBALS_FACTORIES = ['fromglobals', 'createfromglobals'];

    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private HttpMessageTypes $messages,
        private bool $enabled = true
    ) {
    }

    public function getNodeType(): string
    {
        return Node\Expr::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled || (!$node instanceof StaticCall && !$node instanceof New_)) {
            return [];
        }

        if (!$node->class instanceof Name || !$scope->isInClass()) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if ($this->exemptions->isExempt($classReflection->getName(), $scope->getNamespace() ?? '', $scope->getFile())) {
            return [];
        }

        if ($this->messages->isRequestClass($classReflection)) {
            return [];
        }

        $target = $this->resolve($node->class, $scope);
        if ($target === null) {
            return [];
        }

        if ($node instanceof StaticCall) {
            if (!$node->name instanceof Identifier || !in_array(strtolower($node->name->toString()), self::GLOBALS_FACTORIES, true)) {
                return [];
            }

            return [
                RuleErrorBuilder::message(sprintf(
                    'Call to %s::%s() builds a request from the globals outside the platform layer.',
                    $target,
                    $node->name->toString()
                ))
                    ->identifier('phpnomad.runtime.requestFromGlobals')
                    ->tip('Inject PHPNomad\Http\Interfaces\Request or take it as an argument. The platform builds the request for each request.')
                    ->build(),
            ];
        }

        if (!$this->messages->isRequestImplementation($target)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'new %s builds a request outside the platform layer.',
                $target
            ))
                ->identifier('phpnomad.runtime.newRequest')
                ->tip('Inject PHPNomad\Http\Interfaces\Request or take it as an argument. The platform builds the request for each request.')
                ->build(),
        ];
    }

    private function resolve(Name $name, Scope $scope): ?string
    {
        $lower = strtolower($name->toString());

        if (in_array($lower, ['self', 'static'], true)) {
            return $scope->getClassReflection()?->getName();
        }

        if ($lower === 'parent') {
            return $scope->getClassReflection()?->getParentClass()?->getName();
        }

        return $scope->resolveName($name);
    }
}
