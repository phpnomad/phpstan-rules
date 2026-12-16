<?php

namespace PHPNomad\PhpstanRules\Services;

use PHPNomad\PhpstanRules\Collectors\InstantiationCollector;
use PHPStan\Node\CollectedDataNode;

/**
 * Reads the instantiation sites that InstantiationCollector found and answers
 * which classes ordinary code builds with "new".
 *
 * A class that ordinary code builds lives for one call. A class that only
 * container wiring builds, or that nothing builds by hand, is one the
 * container keeps for the life of the process.
 */
final class OrdinaryInstantiations
{
    /**
     * Lower-cased names of classes that some code outside container wiring
     * builds with "new".
     *
     * @return array<string, true>
     */
    public static function classes(CollectedDataNode $node): array
    {
        $bindings = [];
        $calls = [];

        foreach ($node->get(InstantiationCollector::class) as $file => $lists) {
            foreach ($lists as $list) {
                foreach ($list as [$class, $context, $line]) {
                    $site = $file . ':' . $line . ':' . strtolower($class);
                    if ($context === InstantiationCollector::BINDING) {
                        $bindings[$site] = true;
                    } elseif ($context === InstantiationCollector::CALL) {
                        $calls[$site] = $class;
                    }
                }
            }
        }

        $built = [];
        foreach ($calls as $site => $class) {
            if (!isset($bindings[$site])) {
                $built[strtolower($class)] = true;
            }
        }

        return $built;
    }
}
