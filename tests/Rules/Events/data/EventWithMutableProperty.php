<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events\data;

use PHPNomad\Events\Interfaces\Event;

final class EventWithMutableProperty implements Event
{
    public function __construct(
        public readonly int $orderId,
        public string $status
    ) {
    }

    public static function getId(): string
    {
        return 'mutable_event';
    }
}
