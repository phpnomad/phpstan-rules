<?php

namespace PHPNomad\PhpstanRules\Services;

/**
 * Decides whether code is exempt from the runtime-state rules.
 *
 * Platform-layer code (the code that owns the runtime, such as a worker loop
 * or a request adapter) is allowed to touch static and global state. The
 * defaults follow the Stack Elevator convention: any namespace with an
 * Integration, Platform, or WordPress segment, and any package directory whose
 * name ends in "-integration".
 */
final class RuntimeStateExemptions
{
    /**
     * @param list<string> $platformNamespaces Namespace patterns for the platform layer. "*" wildcards allowed.
     * @param list<string> $platformPaths File path patterns for the platform layer. "*" wildcards allowed.
     * @param list<string> $exemptClasses Class name patterns exempt from every runtime-state rule. "*" wildcards allowed.
     */
    public function __construct(
        private array $platformNamespaces = [],
        private array $platformPaths = [],
        private array $exemptClasses = []
    ) {
    }

    public function isPlatformCode(string $namespace, string $file): bool
    {
        $namespace = '\\' . trim($namespace, '\\') . '\\';

        foreach ($this->platformNamespaces as $pattern) {
            if (fnmatch($this->normalizeNamespacePattern($pattern), $namespace, FNM_NOESCAPE)) {
                return true;
            }
        }

        $file = str_replace('\\', '/', $file);

        foreach ($this->platformPaths as $pattern) {
            if ($pattern !== '' && fnmatch(str_replace('\\', '/', $pattern), $file)) {
                return true;
            }
        }

        return false;
    }

    public function isExemptClass(?string $className): bool
    {
        if ($className === null || $className === '') {
            return false;
        }

        $className = ltrim($className, '\\');

        foreach ($this->exemptClasses as $pattern) {
            if (fnmatch(ltrim($pattern, '\\'), $className, FNM_NOESCAPE)) {
                return true;
            }
        }

        return false;
    }

    public function isExempt(?string $className, string $namespace, string $file): bool
    {
        return $this->isExemptClass($className) || $this->isPlatformCode($namespace, $file);
    }

    /**
     * Wraps a pattern so "*\Integration\*" matches the namespace "Foo\Integration".
     * A pattern without wildcards matches that namespace and everything below it.
     */
    private function normalizeNamespacePattern(string $pattern): string
    {
        $pattern = '\\' . trim($pattern, '\\');

        if (!str_contains($pattern, '*')) {
            return $pattern . '\\*';
        }

        return $pattern;
    }
}
