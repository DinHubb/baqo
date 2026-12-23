<?php

namespace Database\Factories;

use App\Enums\CallbackTopic;
use App\Models\Callback;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Callback>
 */
class CallbackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'topic' => CallbackTopic::Maraka,
            'name' => fake()->firstName(),
            'phone' => '+992900000000',
            'locale' => 'ru',
        ];
    }

    /**
     * Mark the request as answered.
     */
    public function handled(?User $user = null): static
    {
        return $this->state([
            'handled_at' => now(),
            'handled_by_id' => $user !== null ? $user->id : User::factory(),
        ]);
    }
}
