<?php

namespace App\Models;

use App\Concerns\CatalogItem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A city district.
 *
 * @property int $id
 * @property string $slug
 * @property array{ru: string, tg: string} $name
 * @property int $position
 * @property bool $is_active
 */
#[Fillable(['slug', 'name', 'position', 'is_active'])]
class District extends Model
{
    use CatalogItem;

    /**
     * @return HasMany<Mosque, $this>
     */
    public function mosques(): HasMany
    {
        return $this->hasMany(Mosque::class);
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
