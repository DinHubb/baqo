<?php

namespace App\Http\Requests\Site;

use App\Concerns\PhoneValidationRules;
use App\Enums\AgeGroup;
use App\Enums\Gender;
use App\Enums\PickupLocation;
use App\Models\Cemetery;
use App\Models\Extra;
use App\Models\Mosque;
use App\Models\Package;
use App\Services\JanazaSchedule;
use App\Services\PrayerTimeService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    use PhoneValidationRules;

    /**
     * @var array{janaza_at: mixed, janaza_prayer: mixed}|null
     */
    private ?array $janaza = null;

    /**
     * Anyone may order; the route is rate limited.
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
            'gender' => ['required', Rule::enum(Gender::class)],
            'age_group' => ['required', Rule::enum(AgeGroup::class)],
            'pickup_location' => ['required', Rule::enum(PickupLocation::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'floor' => ['required', 'integer', 'between:1,30'],
            'has_lift' => ['required', 'boolean'],
            'death_day' => ['required', Rule::in(['today', 'yesterday'])],
            'died_at_time' => ['nullable', 'date_format:H:i'],
            'slot' => ['required', 'string'],
            'mosque' => ['required', 'string', $this->offered('mosques')],
            'cemetery' => ['required', 'string', $this->offered('cemeteries')],
            'has_plot' => ['required', 'boolean'],
            'package' => ['required', 'string', $this->offered('packages')],
            'extras' => ['array'],
            'extras.*' => ['string', 'distinct', $this->offered('extras')],
            'wishes' => ['nullable', 'string', 'max:2000'],
            'contact_name' => ['required', 'string', 'min:2', 'max:255'],
            'contact_phone' => $this->phoneRules(),
            'contact_relation' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * The visitor may have spent a while on the form, so the slot is checked against the current time.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(JanazaSchedule $schedule): array
    {
        return [
            function (Validator $validator) use ($schedule): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $janaza = $schedule->find(
                    $this->string('slot')->value(),
                    Mosque::query()->where('slug', $this->input('mosque'))->firstOrFail(),
                    Cemetery::query()->where('slug', $this->input('cemetery'))->firstOrFail(),
                    $this->integer('floor'),
                    $this->boolean('has_lift'),
                );

                if ($janaza === null) {
                    $validator->errors()->add('slot', __('This janaza time is no longer available.'));

                    return;
                }

                $this->janaza = ['janaza_at' => $janaza['at'], 'janaza_prayer' => $janaza['prayer']];
            },
        ];
    }

    /**
     * Fields for ApplicationService, with catalogue slugs replaced by ids.
     *
     * @return array<string, mixed>
     */
    public function applicationData(PrayerTimeService $prayerTimes): array
    {
        return [
            ...$this->safe()->except(['death_day', 'slot', 'mosque', 'cemetery', 'package', 'extras']),
            ...($this->janaza ?? []),
            'died_on' => $prayerTimes->today()->subDays($this->validated('death_day') === 'yesterday' ? 1 : 0)->format('Y-m-d'),
            'mosque_id' => Mosque::query()->where('slug', $this->validated('mosque'))->valueOrFail('id'),
            'cemetery_id' => Cemetery::query()->where('slug', $this->validated('cemetery'))->valueOrFail('id'),
            'package_id' => Package::query()->where('slug', $this->validated('package'))->valueOrFail('id'),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function extraIds(): array
    {
        return Extra::query()->whereIn('slug', $this->validated('extras') ?? [])->pluck('id')->all();
    }

    private function offered(string $table): Exists
    {
        return Rule::exists($table, 'slug')->where('is_active', true);
    }
}
