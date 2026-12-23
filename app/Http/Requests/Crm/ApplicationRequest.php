<?php

namespace App\Http\Requests\Crm;

use App\Concerns\PhoneValidationRules;
use App\Enums\AgeGroup;
use App\Enums\Gender;
use App\Enums\JanazaPrayer;
use App\Enums\PickupLocation;
use App\Models\Application;
use App\Services\PrayerTimeService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Details entered by staff, the same for a new and an existing application. Unlike on the
 * site, the place and time may be left for later and the crew's reserve time is not enforced.
 */
class ApplicationRequest extends FormRequest
{
    use PhoneValidationRules;

    /**
     * Access is enforced by the route's `can` middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(PrayerTimeService $prayerTimes): array
    {
        return [
            'contact_name' => ['required', 'string', 'min:2', 'max:255'],
            'contact_phone' => $this->phoneRules(),
            'contact_relation' => ['nullable', 'string', 'max:100'],
            'deceased_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'age_group' => ['required', Rule::enum(AgeGroup::class)],
            'died_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$prayerTimes->today()->format('Y-m-d')],
            'died_at_time' => ['nullable', 'date_format:H:i'],
            'pickup_location' => ['required', Rule::enum(PickupLocation::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'integer', 'between:1,30'],
            'has_lift' => ['required', 'boolean'],
            'janaza_date' => ['nullable', 'required_with:janaza_time', 'date_format:Y-m-d'],
            'janaza_time' => ['nullable', 'required_with:janaza_date', 'date_format:H:i'],
            'janaza_prayer' => ['nullable', Rule::enum(JanazaPrayer::class)],
            'mosque_id' => ['nullable', 'integer', Rule::exists('mosques', 'id')],
            'cemetery_id' => ['nullable', 'integer', Rule::exists('cemeteries', 'id')],
            'has_plot' => ['required', 'boolean'],
            'package_id' => ['required', 'integer', Rule::exists('packages', 'id')],
            'extras' => ['array'],
            'extras.*' => ['integer', 'distinct', Rule::exists('extras', 'id')],
            'wishes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Заполните поле.',
            'required_with' => 'Укажите и дату, и время джаназы.',
            'contact_name.min' => 'Имя слишком короткое.',
            'contact_phone.regex' => 'Проверьте номер телефона.',
            'died_on.before_or_equal' => 'Дата смерти не может быть в будущем.',
            'date_format' => 'Неверный формат.',
            'floor.between' => 'Этаж от 1 до 30.',
            'max' => 'Слишком длинный текст, максимум :max символов.',
        ];
    }

    /**
     * Fields for ApplicationService.
     *
     * @return array<string, mixed>
     */
    public function applicationData(): array
    {
        $date = $this->validated('janaza_date');
        $data = [
            ...$this->safe()->except(['janaza_date', 'janaza_time', 'extras']),
            'janaza_at' => $date !== null
                ? CarbonImmutable::parse("{$date} {$this->validated('janaza_time')}", config('janaza.timezone'))->utc()
                : null,
        ];

        // The map point belongs to the address the family picked, so it does not outlive that address.
        $application = $this->route('application');

        if ($application instanceof Application && $application->address !== ($data['address'] ?? null)) {
            $data['latitude'] = null;
            $data['longitude'] = null;
        }

        return $data;
    }

    /**
     * @return array<int, int>
     */
    public function extraIds(): array
    {
        return array_map(intval(...), $this->validated('extras') ?? []);
    }
}
