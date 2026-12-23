<?php

namespace App\Models;

use App\Concerns\CatalogItem;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A funeral package with a fixed price.
 *
 * @property int $id
 * @property string $slug
 * @property array{ru: string, tg: string} $name
 * @property int $price
 * @property bool $is_highlighted
 * @property array{ru: string, tg: string} $tagline
 * @property array{ru: string, tg: string} $description
 * @property array<int, array{ru: string, tg: string}> $features
 * @property int $position
 * @property bool $is_active
 */
#[Fillable(['slug', 'name', 'price', 'is_highlighted', 'tagline', 'description', 'features', 'position', 'is_active'])]
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use CatalogItem, HasFactory;

    /**
     * Extras already covered by the package price.
     *
     * @return BelongsToMany<Extra, $this>
     */
    public function includedExtras(): BelongsToMany
    {
        return $this->belongsToMany(Extra::class);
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
            'is_highlighted' => 'boolean',
            'tagline' => 'array',
            'description' => 'array',
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
