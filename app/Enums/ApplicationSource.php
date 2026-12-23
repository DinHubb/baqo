<?php

namespace App\Enums;

/**
 * How the application reached us.
 */
enum ApplicationSource: string
{
    case Site = 'site';
    case Phone = 'phone';
}
