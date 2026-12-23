<?php

namespace App\Http\Resources;

use App\Models\Application;
use App\Models\ApplicationStatusChange;
use App\Models\Extra;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An application as staff see it, contacts included.
 *
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $janazaAt = $this->janaza_at?->setTimezone(config('janaza.timezone'));

        return [
            'id' => $this->id,
            'number' => $this->number,
            'public_id' => $this->public_id,
            'share_id' => $this->share_id,
            'status' => $this->status->value,
            'next_status' => $this->status->next()?->value,
            'previous_status' => $this->status->previous()?->value,
            'cancel_reason' => $this->cancel_reason,
            'source' => $this->source->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'deceased_name' => $this->deceased_name,
            'gender' => $this->gender->value,
            'age_group' => $this->age_group->value,
            'died_on' => $this->died_on?->format('Y-m-d'),
            'died_at_time' => $this->died_at_time,
            'pickup_location' => $this->pickup_location->value,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'floor' => $this->floor,
            'has_lift' => $this->has_lift,
            'janaza_at' => $this->janaza_at?->toIso8601String(),
            'janaza_date' => $janazaAt?->format('Y-m-d'),
            'janaza_time' => $janazaAt?->format('H:i'),
            'janaza_prayer' => $this->janaza_prayer?->value,
            'mosque_id' => $this->mosque_id,
            'mosque' => $this->whenLoaded('mosque', fn (): ?string => $this->mosque?->name['ru']),
            'cemetery_id' => $this->cemetery_id,
            'cemetery' => $this->whenLoaded('cemetery', fn (): ?string => $this->cemetery?->name['ru']),
            'has_plot' => $this->has_plot,
            'package_id' => $this->package_id,
            'package' => $this->whenLoaded('package', fn (): string => $this->package->name['ru']),
            'package_price' => $this->package_price,
            'extras' => $this->whenLoaded('extras', fn (): array => $this->extras->map(fn (Extra $extra): array => [
                'id' => $extra->id,
                'name' => $extra->name['ru'],
                'price' => (int) $extra->getRelationValue('pivot')->price,
            ])->all()),
            'total' => $this->total,
            'wishes' => $this->wishes,
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'contact_relation' => $this->contact_relation,
            'history' => $this->whenLoaded('statusChanges', fn (): array => $this->statusChanges->map(fn (ApplicationStatusChange $change): array => [
                'id' => $change->id,
                'status' => $change->status->value,
                'user' => $change->user?->name,
                'created_at' => $change->created_at?->toIso8601String(),
            ])->all()),
        ];
    }
}
