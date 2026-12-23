<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Cemetery;
use App\Models\District;
use App\Models\Extra;
use App\Models\Mosque;
use App\Models\Package;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * The reference data to choose from: keyed by slug on the public site, by database id in the CRM.
 */
class CatalogService
{
    /**
     * Everything the order form needs.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function all(): array
    {
        return [
            'packages' => $this->packages(),
            'extras' => $this->extras(),
            'districts' => $this->districts(),
            'mosques' => $this->mosques(),
            'cemeteries' => $this->cemeteries(),
        ];
    }

    /**
     * Options for the CRM form. Items hidden from the site stay selectable where the application already uses them.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function forStaff(?Application $application = null): array
    {
        return [
            'packages' => $this->options(Package::query()->with('includedExtras'), [$application?->package_id])
                ->map(fn (Package $package): array => [
                    'id' => $package->id,
                    'name' => $package->name['ru'],
                    'price' => $package->price,
                    'included_extras' => $package->includedExtras->modelKeys(),
                ])->all(),
            'extras' => $this->options(Extra::query(), $application?->extras->modelKeys() ?? [])
                ->map(fn (Extra $extra): array => ['id' => $extra->id, 'name' => $extra->name['ru'], 'price' => $extra->price])->all(),
            'mosques' => $this->options(Mosque::query(), [$application?->mosque_id])
                ->map(fn (Mosque $mosque): array => ['id' => $mosque->id, 'name' => $mosque->name['ru'], 'offset' => $mosque->janaza_offset_minutes])->all(),
            'cemeteries' => $this->options(Cemetery::query(), [$application?->cemetery_id])
                ->map(fn (Cemetery $cemetery): array => ['id' => $cemetery->id, 'name' => $cemetery->name['ru']])->all(),
        ];
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<int, int|string|null>  $usedIds
     * @return Collection<int, TModel>
     */
    private function options(Builder $query, array $usedIds): Collection
    {
        return $query
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereIn('id', array_filter($usedIds)))
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function packages(): array
    {
        return Package::query()->available()->get()->map(fn (Package $package): array => [
            'id' => $package->slug,
            'price' => $package->price,
            'highlight' => $package->is_highlighted,
            'title' => $package->name,
            'tagline' => $package->tagline,
            'description' => $package->description,
            'features' => $package->features,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extras(): array
    {
        return Extra::query()->available()->with('includedInPackages')->get()->map(fn (Extra $extra): array => [
            'id' => $extra->slug,
            'price' => $extra->price,
            'includedIn' => $extra->includedInPackages->pluck('slug')->all(),
            'label' => $extra->name,
            'description' => $extra->description,
            'why' => $extra->why,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function districts(): array
    {
        return District::query()->available()->get()->map(fn (District $district): array => [
            'value' => $district->slug,
            'label' => $district->name,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function mosques(): array
    {
        return Mosque::query()->available()->with('district')->get()->map(fn (Mosque $mosque): array => [
            'id' => $mosque->slug,
            'district' => $mosque->district->slug,
            'offset' => $mosque->janaza_offset_minutes,
            'name' => $mosque->name,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cemeteries(): array
    {
        return Cemetery::query()->available()->get()->map(fn (Cemetery $cemetery): array => [
            'id' => $cemetery->slug,
            'zone' => $cemetery->zone,
            'name' => $cemetery->name,
        ])->all();
    }
}
