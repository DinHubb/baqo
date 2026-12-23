<?php

namespace App\Models;

use App\Concerns\CatalogItem;
use Database\Factories\ExtraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A paid service added on top of a package.
 *
 * @property int $id
 * @property string $slug
 * @property array{ru: string, tg: string} $name
 * @property int $price
 * @property array{ru: string, tg: string} $description
 * @property array{ru: string, tg: string}|null $why
 * @property int $position
 * @property bool $is_active
 */
#[Fillable(['slug', 'name', 'price', 'description', 'why', 'position', 'is_active'])]
class Extra extends Model
{
    /** @use HasFactory<ExtraFactory> */
    use CatalogItem, HasFactory;

    /**
     * Packages that already include this service.
     *
     * @return BelongsToMany<Package, $this>
     */
    public function includedInPackages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class);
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
            'description' => 'array',
            'why' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
