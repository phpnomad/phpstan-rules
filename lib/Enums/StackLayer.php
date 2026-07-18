<?php

namespace PHPNomad\PhpstanRules\Enums;

/**
 * The three layers of the Stack Elevator architecture.
 *
 * Dependencies only point upward: Platform → Service → Core.
 */
enum StackLayer
{
    case Core;
    case Service;
    case Platform;
}
