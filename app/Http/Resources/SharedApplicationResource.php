<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use App\Enums\PickupLocation;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Time and place of the janaza for relatives: no contacts, no bill, no link to the family's page.
 *
 * @mixin Application
 */
class SharedApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'is_confirmed' => $this->status !== ApplicationStatus::New,
            'deceased_name' => $this->deceased_name,
            'gender' => $this->gender->value,
            'farewell_at' => $this->farewellAt()?->toIso8601String(),
            'farewell_address' => $this->pickup_location === PickupLocation::Home ? $this->address : null,
            'janaza_at' => $this->janaza_at?->toIso8601String(),
            'janaza_prayer' => $this->janaza_prayer?->value,
            'mosque' => $this->mosque?->name,
            'cemetery' => $this->cemetery?->name,
            'has_stream' => $this->hasExtra('stream'),
        ];
    }
}
