<?php

namespace App\Exceptions;

use App\Enums\ApplicationStatus;
use DomainException;

class InvalidStatusChange extends DomainException
{
    public static function between(ApplicationStatus $from, ApplicationStatus $to): self
    {
        return new self("An application cannot change from [{$from->value}] to [{$to->value}].");
    }
}
