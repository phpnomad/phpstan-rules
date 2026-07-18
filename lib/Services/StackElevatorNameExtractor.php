<?php

namespace PHPNomad\PhpstanRules\Services;

use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;

/**
 * Extracts the class/function name references carried by an AST node.
 *
 * PHPStan only dispatches rules on the nodes its NodeScopeResolver
 * visits (statements, expressions, params, attributes) — never on bare
 * Name sub-nodes. This service knows, for each visited node type, which
 * Name references it carries: imports, extends/implements, trait uses,
 * type declarations, instantiations, static accesses, catches, and
 * attributes.
 */
final class StackElevatorNameExtractor
{
    /**
     * @return list<Name>
     */
    public function extract(Node $node): array
    {
        if ($node instanceof Stmt\Use_) {
            return array_values(array_map(static fn ($use) => $use->name, $node->uses));
        }

        if ($node instanceof Stmt\GroupUse) {
            $names = [];

            foreach ($node->uses as $use) {
                $name = Name::concat($node->prefix, $use->name, $use->name->getAttributes());

                if ($name !== null) {
                    $names[] = $name;
                }
            }

            return $names;
        }

        if ($node instanceof Stmt\TraitUse) {
            return array_values($node->traits);
        }

        if ($node instanceof Stmt\Class_) {
            $names = array_values($node->implements);

            if ($node->extends !== null) {
                $names[] = $node->extends;
            }

            return $names;
        }

        if ($node instanceof Stmt\Interface_) {
            return array_values($node->extends);
        }

        if ($node instanceof Stmt\Enum_) {
            return array_values($node->implements);
        }

        if ($node instanceof Stmt\Property) {
            return $this->fromType($node->type);
        }

        if ($node instanceof Stmt\ClassConst) {
            return $this->fromType($node->type);
        }

        if ($node instanceof FunctionLike) {
            $names = [];

            foreach ($node->getParams() as $param) {
                foreach ($this->fromType($param->type) as $name) {
                    $names[] = $name;
                }
            }

            foreach ($this->fromType($node->getReturnType()) as $name) {
                $names[] = $name;
            }

            return $names;
        }

        if ($node instanceof Expr\New_
            || $node instanceof Expr\StaticCall
            || $node instanceof Expr\StaticPropertyFetch
            || $node instanceof Expr\ClassConstFetch
            || $node instanceof Expr\Instanceof_
        ) {
            return $node->class instanceof Name ? [$node->class] : [];
        }

        if ($node instanceof Stmt\Catch_) {
            return array_values($node->types);
        }

        if ($node instanceof Expr\FuncCall) {
            return $node->name instanceof Name && $node->name->isFullyQualified() ? [$node->name] : [];
        }

        if ($node instanceof Node\Attribute) {
            return [$node->name];
        }

        return [];
    }

    /**
     * @param Identifier|Name|ComplexType|null $type
     *
     * @return list<Name>
     */
    private function fromType(Identifier|Name|ComplexType|null $type): array
    {
        if ($type instanceof Name) {
            return [$type];
        }

        if ($type instanceof NullableType) {
            return $this->fromType($type->type);
        }

        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            $names = [];

            foreach ($type->types as $inner) {
                foreach ($this->fromType($inner) as $name) {
                    $names[] = $name;
                }
            }

            return $names;
        }

        return [];
    }
}
