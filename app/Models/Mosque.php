<?php

namespace App\Models;

use App\Concerns\CatalogItem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A mosque where the janaza is held.
 *
 * @property int $id
 * @property string $slug
 * @property array{ru: string, tg: string} $name
 * @property int $district_id
 * @property int $janaza_offset_minutes
 * @property-read District $district
 * @property int $position
 * @property bool $is_active
 */
#[Fillable(['slug', 'name', 'district_id', 'janaza_offset_minutes', 'position', 'is_active'])]
class Mosque extends Model
{
    use CatalogItem;

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
