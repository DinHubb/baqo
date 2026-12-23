<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();
        $text = ['ru' => $name, 'tg' => $name];

        return [
            'slug' => $name,
            'name' => $text,
            'price' => 3900,
            'tagline' => $text,
            'description' => $text,
            'features' => [$text],
        ];
    }
}
