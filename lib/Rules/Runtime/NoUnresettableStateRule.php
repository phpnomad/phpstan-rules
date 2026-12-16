<?php

namespace PHPNomad\PhpstanRules\Rules\Runtime;

use PhpParser\Node;
use PHPNomad\PhpstanRules\Collectors\ClassLifetimeCollector;
use PHPNomad\PhpstanRules\Collectors\FinallyRestoreCollector;
use PHPNomad\PhpstanRules\Collectors\InstancePropertyWriteCollector;
use PHPNomad\PhpstanRules\Services\OrdinaryInstantiations;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Flags a long-lived service that changes its own properties after
 * construction and does not implement CanReset.
 *
 * PHPNomad's container builds a service once and keeps it for the life of the
 * process. In a long-running worker that process serves many requests, so a
 * memo, a cache or a "current" value that a service writes during one request
 * is still there for the next one. CanReset lets the container clear it
 * before each request.
 *
 * The rule looks at the whole code base. It treats a class as a long-lived
 * service when nothing outside container wiring builds it with "new". A class
 * that ordinary code builds lives for one call, so its writes are fine. It
 * skips short-lived types (models, events, tasks, commands, exceptions,
 * Request and Response implementations, facades, initializers), exempt
 * classes and the platform layer.
 *
 * A property that the class puts back in a finally block is scoped to the
 * call, so the rule skips it. Writes in an abstract class count against its
 * concrete subclasses.
 *
 * @implements Rule<CollectedDataNode>
 */
class NoUnresettableStateRule implements Rule
{
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $classes = [];
        foreach ($node->get(ClassLifetimeCollector::class) as $file => $list) {
            foreach ($list as [$name, $abstract, $ancestors, $canReset, $skipped, $exempt]) {
                $classes[$name] = [
                    'abstract' => $abstract,
                    'ancestors' => $ancestors,
                    'canReset' => $canReset,
                    'skipped' => $skipped,
                    'exempt' => $exempt,
                ];
            }
        }

        if ($classes === []) {
            return [];
        }

        $builtByCode = OrdinaryInstantiations::classes($node);

        $restored = [];
        foreach ($node->get(FinallyRestoreCollector::class) as $lists) {
            foreach ($lists as $list) {
                foreach ($list as [$class, $property]) {
                    $restored[$class . '::$' . $property] = true;
                }
            }
        }

        $descendants = [];
        foreach ($classes as $name => $info) {
            foreach ($info['ancestors'] as $ancestor) {
                $descendants[$ancestor][] = $name;
            }
        }

        $isService = static function (string $name) use ($classes, $builtByCode): bool {
            $info = $classes[$name] ?? null;

            return $info !== null
                && !$info['abstract']
                && !$info['canReset']
                && !$info['skipped']
                && !$info['exempt']
                && !isset($builtByCode[strtolower($name)]);
        };

        $errors = [];
        $reported = [];

        foreach ($node->get(InstancePropertyWriteCollector::class) as $file => $lists) {
            foreach ($lists as $list) {
                foreach ($list as [$class, $property, $line]) {
                    $key = $class . '::$' . $property;
                    if (isset($reported[$key]) || isset($restored[$key]) || !isset($classes[$class])) {
                        continue;
                    }

                    $info = $classes[$class];
                    if ($info['canReset'] || $info['exempt'] || $info['skipped']) {
                        continue;
                    }

                    $service = null;
                    if ($isService($class)) {
                        $service = $class;
                    } elseif ($info['abstract']) {
                        foreach ($descendants[$class] ?? [] as $descendant) {
                            if ($isService($descendant)) {
                                $service = $descendant;
                                break;
                            }
                        }
                    }

                    if ($service === null) {
                        continue;
                    }

                    $reported[$key] = true;

                    $message = $service === $class
                        ? sprintf('%s writes $%s outside its constructor and does not implement CanReset.', $class, $property)
                        : sprintf('%s writes $%s outside its constructor, and its subclass %s does not implement CanReset.', $class, $property, $service);

                    $errors[] = RuleErrorBuilder::message($message)
                        ->identifier('phpnomad.runtime.unresettableState')
                        ->file($file)
                        ->line($line)
                        ->tip('The container keeps one object for the life of the process, so in a long-running worker this value carries into the next request. Implement PHPNomad\Di\Interfaces\CanReset and clear it in reset(). If the value is the same for every request and bounded, keep it and add @phpstan-ignore with the reason.')
                        ->build();
                }
            }
        }

        return $errors;
    }
}
