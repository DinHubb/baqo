<?php

namespace App\Http\Resources;

use App\Models\Callback;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A callback request as shown in the CRM.
 *
 * @mixin Callback
 */
class CallbackResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{id: int, topic: string, name: string|null, phone: string, locale: string, created_at: string|null, handled_at: string|null, handled_by: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'topic' => $this->topic->value,
            'name' => $this->name,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'created_at' => $this->created_at?->toIso8601String(),
            'handled_at' => $this->handled_at?->toIso8601String(),
            'handled_by' => $this->handledBy?->name,
        ];
    }
}
