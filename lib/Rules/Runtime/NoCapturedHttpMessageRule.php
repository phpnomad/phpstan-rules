<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PHPNomad\PhpstanRules\Collectors\CapturedHttpMessageCollector;
use PHPNomad\PhpstanRules\Services\OrdinaryInstantiations;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags a class above the platform layer that keeps the Request or Response it
 * received in its constructor, when the container keeps that class.
 *
 * In a long-running worker the platform binds Request and Response to objects
 * that follow the request in progress. An object the container builds before
 * the platform binds them, for example a REST strategy that the loader builds
 * during boot, keeps the boot-time object instead, and every request then
 * reads or writes the same one.
 *
 * Controllers are exempt, because routers build them when they first
 * dispatch, after the platform has bound both. So is any class that ordinary
 * code builds with "new", such as a resolver context made for one request.
 *
 * @implements Rule<CollectedDataNode>
 */
class NoCapturedHttpMessageRule implements Rule
{
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $captured = $node->get(CapturedHttpMessageCollector::class);
        if ($captured === []) {
            return [];
        }

        $builtByCode = OrdinaryInstantiations::classes($node);
        $errors = [];

        foreach ($captured as $file => $lists) {
            foreach ($lists as $list) {
                foreach ($list as [$class, $kind, $line]) {
                    if (isset($builtByCode[strtolower($class)])) {
                        continue;
                    }

                    $errors[] = RuleErrorBuilder::message(sprintf(
                        '%s keeps the %s from its constructor in a property. If the container builds it during boot, every request in a long-running worker shares that %s.',
                        $class,
                        $kind,
                        $kind
                    ))
                        ->identifier('phpnomad.runtime.capturedHttpMessage')
                        ->file($file)
                        ->line($line)
                        ->tip(sprintf(
                            'Take the %s as a method argument, or read it when the request is handled. Controllers are exempt because the router builds them at dispatch time.',
                            $kind
                        ))
                        ->build();
                }
            }
        }

        return $errors;
    }
}
