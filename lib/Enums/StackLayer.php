<?php

namespace PHPNomad\PhpstanRules\Enums;

/**
 * The three layers of the Stack Elevator architecture.
 *
 * Dependencies only point toward Core: Platform → Service → Core.
 */
enum StackLayer
{
    case Core;
    case Service;
    case Platform;
}
