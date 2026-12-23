<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An application as its family sees it. Contacts are left out: the link may be forwarded.
 *
 * @mixin Application
 */
class PublicApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $reachedAt = $this->statusChanges->mapWithKeys(
            fn (ApplicationStatusChange $change): array => [$change->status->value => $change->created_at?->toIso8601String()],
        );

        return [
            'id' => $this->public_id,
            'share_id' => $this->share_id,
            'number' => $this->number,
            'status' => $this->status->value,
            'stages' => array_map(fn (ApplicationStatus $stage): array => [
                'status' => $stage->value,
                'reached_at' => $reachedAt->get($stage->value),
            ], ApplicationStatus::stages()),
            'package' => $this->package->name,
            'total' => $this->total,
            'janaza_at' => $this->janaza_at?->toIso8601String(),
            'janaza_prayer' => $this->janaza_prayer?->value,
            'mosque' => $this->mosque?->name,
        ];
    }
}
