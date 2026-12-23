<?php

namespace App\Models;

use App\Concerns\CatalogItem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A cemetery; the zone affects how much time the crew needs.
 *
 * @property int $id
 * @property string $slug
 * @property array{ru: string, tg: string} $name
 * @property string $zone
 * @property int $position
 * @property bool $is_active
 */
#[Fillable(['slug', 'name', 'zone', 'position', 'is_active'])]
class Cemetery extends Model
{
    use CatalogItem;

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
