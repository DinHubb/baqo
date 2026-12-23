<?php

namespace App\Http\Resources;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An audit log entry as shown in the CRM.
 *
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{id: int, event: string|null, causer: string|null, subject: string|null, changes: array<int, array{field: string, old: mixed, new: mixed}>, created_at: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'causer' => $this->getProperty('causer_name'),
            'subject' => $this->getProperty('subject_name'),
            'changes' => $this->changes(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<int, array{field: string, old: mixed, new: mixed}>
     */
    private function changes(): array
    {
        $old = $this->attribute_changes?->get('old') ?? [];
        $new = $this->attribute_changes?->get('attributes') ?? [];

        return array_map(fn (string $field): array => [
            'field' => $field,
            'old' => $old[$field] ?? null,
            'new' => $new[$field] ?? null,
        ], array_keys([...$old, ...$new]));
    }
}
