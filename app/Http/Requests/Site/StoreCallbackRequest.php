<?php

namespace App\Http\Requests\Site;

use App\Concerns\PhoneValidationRules;
use App\Enums\CallbackTopic;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCallbackRequest extends FormRequest
{
    use PhoneValidationRules;

    /**
     * Anyone may ask for a call; the route is rate limited.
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
            'topic' => ['required', Rule::enum(CallbackTopic::class)],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => $this->phoneRules(),
        ];
    }
}
