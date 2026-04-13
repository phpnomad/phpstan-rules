<?php

namespace PHPNomad\PhpstanRules\Tests\Rules\Events\data;

use PHPNomad\Events\Interfaces\Event;

class NonFinalEvent implements Event
{
    public function __construct(
        public readonly int $orderId
    ) {
    }

    public static function getId(): string
    {
        return 'non_final_event';
    }
}
