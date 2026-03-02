<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SettingsUser>
 */
class SettingsUserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => $this->faker->numberBetween(1, 10),
            'profile_transparency_id' => $this->faker->numberBetween(1, 10),
            'accessibility_id' => $this->faker->numberBetween(1, 10),
            'data_privacy_id' => $this->faker->numberBetween(1, 10),
            'preferences_id' => $this->faker->numberBetween(1, 10),
        ];
    }
}
