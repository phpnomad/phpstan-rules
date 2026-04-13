<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events\data;

use PHPNomad\Events\Interfaces\Event;

final class ValidEvent implements Event
{
    public function __construct(
        public readonly int $orderId,
        public readonly string $status
    ) {
    }

    public static function getId(): string
    {
        return 'valid_event';
    }
}
