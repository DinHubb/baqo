<?php

namespace Database\Seeders;

use App\Models\Cemetery;
use App\Models\District;
use App\Models\Extra;
use App\Models\Mosque;
use App\Models\Package;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CatalogSeeder extends Seeder
{
    /**
     * Fill the reference tables. Existing rows are left alone, so prices edited later survive a re-run.
     */
    public function run(): void
    {
        $catalog = File::json(database_path('seeders/data/catalog.json'));

        DB::transaction(function () use ($catalog): void {
            foreach ($catalog['packages'] as $position => $item) {
                Package::firstOrCreate(['slug' => $item['id']], [
                    'name' => $item['title'],
                    'price' => $item['price'],
                    'is_highlighted' => $item['highlight'] ?? false,
                    'tagline' => $item['tagline'],
                    'description' => $item['description'],
                    'features' => $item['features'],
                    'position' => $position,
                ]);
            }

            foreach ($catalog['extras'] as $position => $item) {
                $extra = Extra::firstOrCreate(['slug' => $item['id']], [
                    'name' => $item['label'],
                    'price' => $item['price'],
                    'description' => $item['description'],
                    'why' => $item['why'] ?? null,
                    'position' => $position,
                ]);

                if ($extra->wasRecentlyCreated) {
                    $extra->includedInPackages()->attach(
                        Package::query()->whereIn('slug', $item['includedIn'] ?? [])->pluck('id'),
                    );
                }
            }

            foreach ($catalog['districts'] as $position => $item) {
                District::firstOrCreate(['slug' => $item['value']], [
                    'name' => $item['label'],
                    'position' => $position,
                ]);
            }

            foreach ($catalog['mosques'] as $position => $item) {
                Mosque::firstOrCreate(['slug' => $item['id']], [
                    'name' => $item['name'],
                    'district_id' => District::query()->where('slug', $item['district'])->valueOrFail('id'),
                    'janaza_offset_minutes' => $item['offset'],
                    'position' => $position,
                ]);
            }

            foreach ($catalog['cemeteries'] as $position => $item) {
                Cemetery::firstOrCreate(['slug' => $item['id']], [
                    'name' => $item['name'],
                    'zone' => $item['zone'],
                    'position' => $position,
                ]);
            }
        });
    }
}
