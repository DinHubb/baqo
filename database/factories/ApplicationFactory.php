<?php

namespace Database\Factories;

use App\Enums\AgeGroup;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\Gender;
use App\Enums\PickupLocation;
use App\Models\Application;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => ApplicationStatus::New,
            'source' => ApplicationSource::Site,
            'gender' => fake()->randomElement(Gender::cases()),
            'age_group' => AgeGroup::Adult,
            'pickup_location' => PickupLocation::Home,
            'address' => fake()->streetAddress(),
            'package_id' => Package::factory(),
            'package_price' => 3900,
            'total' => 3900,
            'contact_name' => fake()->name(),
            'contact_phone' => '+992900000000',
        ];
    }

    /**
     * Put the application at the given stage.
     */
    public function status(ApplicationStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
