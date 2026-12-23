<?php

namespace App\Enums;

/**
 * The site section where the visitor asked for a call.
 */
enum CallbackTopic: string
{
    case Maraka = 'maraka';
    case Sadaqa = 'sadaqa';
}
