<?php

namespace App\Services;

use App\Models\Cemetery;
use App\Models\District;
use App\Models\Extra;
use App\Models\Mosque;
use App\Models\Package;

/**
 * The reference data offered on the public site, keyed by slug instead of database id.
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
