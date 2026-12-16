<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PHPNomad\PhpstanRules\Collectors\StaticPropertyDeclarationCollector;
use PHPNomad\PhpstanRules\Collectors\StaticPropertyWriteCollector;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags a static property that code writes to after its declaration.
 *
 * A static property that no code writes to is a constant in disguise and is
 * fine. One that code writes to carries state from one request to the next
 * when the process lives longer than a request.
 *
 * @implements Rule<CollectedDataNode>
 */
class NoMutableStaticPropertyRule implements Rule
{
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $written = [];
        foreach ($node->get(StaticPropertyWriteCollector::class) as $file => $lists) {
            foreach ($lists as $list) {
                foreach ($list as [$class, $property, $line]) {
                    $written[$class . '::$' . $property] ??= [$file, $line];
                }
            }
        }

        if ($written === []) {
            return [];
        }

        $errors = [];
        $seen = [];

        foreach ($node->get(StaticPropertyDeclarationCollector::class) as $file => $lists) {
            foreach ($lists as $list) {
                foreach ($list as [$class, $property, $display, $line]) {
                    $key = $class . '::$' . $property;
                    if (!isset($written[$key])) {
                        continue;
                    }

                    $dedupe = $file . ':' . $line . ':' . $display;
                    if (isset($seen[$dedupe])) {
                        continue;
                    }
                    $seen[$dedupe] = true;

                    [$writeFile, $writeLine] = $written[$key];

                    $errors[] = RuleErrorBuilder::message(sprintf(
                        'Static property %s is written after its declaration.',
                        $display
                    ))
                        ->identifier('phpnomad.runtime.mutableStaticProperty')
                        ->file($file)
                        ->line($line)
                        ->tip(sprintf(
                            'First write is in %s on line %d. A long-running worker keeps this value between requests. Hold the state in an object the container manages and implement CanReset.',
                            basename($writeFile),
                            $writeLine
                        ))
                        ->build();
                }
            }
        }

        return $errors;
    }
}
