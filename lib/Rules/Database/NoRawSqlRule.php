<?php

namespace PHPNomad\PhpstanRules\Rules\Database;

use PhpParser\Node;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<String_>
 */
class NoRawSqlRule implements Rule
{
    private const SQL_PATTERN = '/\b(SELECT\s+.+\s+FROM|INSERT\s+INTO|UPDATE\s+\S+\s+SET|DELETE\s+FROM|ALTER\s+TABLE|DROP\s+TABLE|CREATE\s+TABLE)\b/i';

    public function getNodeType(): string
    {
        return String_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $value = $node->value;

        if (strlen($value) < 10) {
            return [];
        }

        if (!preg_match(self::SQL_PATTERN, $value)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Raw SQL detected. Use PHPNomad datastore patterns instead of writing SQL directly.'
            )
                ->identifier('phpnomad.database.rawSql')
                ->build(),
        ];
    }
}
