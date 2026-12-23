<?php

namespace App\Concerns;

trait PhoneValidationRules
{
    /**
     * A required phone number, typed with any usual separators.
     *
     * @return array<int, string>
     */
    protected function phoneRules(): array
    {
        return ['required', 'string', 'regex:/^\+?[\d\s()-]{7,25}$/'];
    }
}
