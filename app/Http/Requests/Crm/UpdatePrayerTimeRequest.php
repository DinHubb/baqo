<?php

namespace App\Http\Requests\Crm;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePrayerTimeRequest extends FormRequest
{
    /**
     * Access is enforced by the route's `can:manage prayer times` middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'zuhr' => ['required', 'date_format:H:i'],
            'asr' => ['required', 'date_format:H:i', 'after:zuhr'],
        ];
    }
}
