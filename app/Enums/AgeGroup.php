<?php

namespace App\Enums;

/**
 * Whether the deceased is an adult or a child.
 */
enum AgeGroup: string
{
    case Adult = 'adult';
    case Child = 'child';
}
