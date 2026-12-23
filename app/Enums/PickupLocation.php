<?php

namespace App\Enums;

/**
 * Where the deceased is picked up from.
 */
enum PickupLocation: string
{
    case Home = 'home';
    case Hospital = 'hospital';
    case Morgue = 'morgue';
}
