<?php

namespace PHPNomad\PhpstanRules\Services;

use PHPNomad\PhpstanRules\Enums\StackLayer;

/**
 * Resolves which Stack Elevator layer a namespace or symbol belongs to.
 *
 * Layers are marked by namespace segments (e.g. "Core", "Service",
 * "Platform"). Because a layer segment can also appear as a domain name
 * (e.g. Novatorius\Quartermaster\Platform\Core\...), the LAST matching
 * segment in the namespace determines the layer.
 */
final class StackElevatorLayerResolver
{
    /**
     * @param list<string> $namespaceRoots Vendor roots the convention applies to (e.g. ["Novatorius", "PHPNomad"]).
     * @param list<string> $coreSegments Namespace segments that mark the Core layer.
     * @param list<string> $serviceSegments Namespace segments that mark the Service layer.
     * @param list<string> $platformSegments Namespace segments that mark the Platform layer.
     * @param list<string> $excludeNamespaces Namespace prefixes to grandfather (skip entirely). Supports "*" wildcards.
     */
    public function __construct(
        private array $namespaceRoots,
        private array $coreSegments,
        private array $serviceSegments,
        private array $platformSegments,
        private array $excludeNamespaces = []
    ) {
    }

    public function isUnderRoots(string $name): bool
    {
        return $this->matchesAnyPrefix($name, $this->namespaceRoots);
    }

    public function isExcluded(string $namespace): bool
    {
        return $this->matchesAnyPrefix($namespace, $this->excludeNamespaces);
    }

    /**
     * Determines the layer of a namespace. Every segment participates.
     */
    public function layerOfNamespace(string $namespace): ?StackLayer
    {
        return $this->layerOfSegments(explode('\\', trim($namespace, '\\')));
    }

    /**
     * Determines the layer of a fully qualified symbol (class, function,
     * or constant). The final segment is the symbol's own name, so it is
     * ignored — only the namespace it lives in marks the layer.
     */
    public function layerOfSymbol(string $symbol): ?StackLayer
    {
        $parts = explode('\\', trim($symbol, '\\'));
        array_pop($parts);

        return $this->layerOfSegments($parts);
    }

    /**
     * Checks a name against a list of namespace prefixes. Entries match
     * the namespace itself or anything nested beneath it, and may use
     * "*" wildcards (fnmatch semantics).
     *
     * @param list<string> $prefixes
     */
    public function matchesAnyPrefix(string $name, array $prefixes): bool
    {
        $name = trim($name, '\\');

        foreach ($prefixes as $prefix) {
            $prefix = trim($prefix, '\\');

            if ($prefix === '') {
                continue;
            }

            if (str_contains($prefix, '*')) {
                if (fnmatch($prefix, $name, FNM_NOESCAPE) || fnmatch($prefix . '\\*', $name, FNM_NOESCAPE)) {
                    return true;
                }

                continue;
            }

            if ($name === $prefix || str_starts_with($name, $prefix . '\\')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $segments
     */
    private function layerOfSegments(array $segments): ?StackLayer
    {
        $layer = null;

        foreach ($segments as $segment) {
            if (in_array($segment, $this->coreSegments, true)) {
                $layer = StackLayer::Core;
            } elseif (in_array($segment, $this->serviceSegments, true)) {
                $layer = StackLayer::Service;
            } elseif (in_array($segment, $this->platformSegments, true)) {
                $layer = StackLayer::Platform;
            }
        }

        return $layer;
    }
}
