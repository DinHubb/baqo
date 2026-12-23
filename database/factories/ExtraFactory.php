<?php

namespace Database\Factories;

use App\Models\Extra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Extra>
 */
class ExtraFactory extends Factory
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
            'price' => 600,
            'description' => $text,
        ];
    }
}
