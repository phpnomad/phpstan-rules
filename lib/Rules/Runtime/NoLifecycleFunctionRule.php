<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPNomad\PhpstanRules\Services\RuntimeStateExemptions;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags calls above the platform layer to functions that act on the PHP
 * process or the server API rather than on one request, such as
 * register_shutdown_function() and fastcgi_finish_request().
 *
 * A shutdown function runs when the process ends. Under php-fpm that is the
 * end of the request. In a long-running worker it is when the worker stops,
 * so work queued there waits for many requests or never runs. Functions that
 * finish a response belong to one server API and are the platform's job.
 *
 * @implements Rule<FuncCall>
 */
class NoLifecycleFunctionRule implements Rule
{
    /**
     * @param list<string> $functions Function names to flag.
     */
    public function __construct(
        private RuntimeStateExemptions $exemptions,
        private bool $enabled = true,
        private array $functions = []
    ) {
    }

    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled || !$node->name instanceof Name) {
            return [];
        }

        $name = strtolower(ltrim($node->name->toString(), '\\'));
        $listed = array_map(static fn(string $f): string => strtolower(ltrim($f, '\\')), $this->functions);
        if (!in_array($name, $listed, true)) {
            return [];
        }

        $class = $scope->isInClass() ? $scope->getClassReflection()->getName() : null;
        if ($this->exemptions->isExempt($class, $scope->getNamespace() ?? '', $scope->getFile())) {
            return [];
        }

        $tip = $name === 'register_shutdown_function'
            ? 'In a long-running worker a shutdown function runs when the worker stops, not when the request ends. Queue the work in a CanReset service and let the platform run it after each response.'
            : 'This function belongs to one server API. Let the platform layer finish the response.';

        return [
            RuleErrorBuilder::message(sprintf(
                '%s() acts on the PHP process, not the request, and must not be called outside the platform layer.',
                $name
            ))
                ->identifier('phpnomad.runtime.lifecycleFunction')
                ->tip($tip)
                ->build(),
        ];
    }
}
