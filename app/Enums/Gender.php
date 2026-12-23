<?php

namespace App\Enums;

/**
 * Decides whether male or female washers are sent.
 */
enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
}
