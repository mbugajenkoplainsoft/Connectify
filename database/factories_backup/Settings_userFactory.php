<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Settings_user>
 */
class Settings_userFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => $this->faker->numberBetween(1, 100),
            'profile_transparency_id' => $this->faker->numberBetween(1, 100),
            'accessibility_id' => $this->faker->numberBetween(1, 100),
            'data_privacy_id' => $this->faker->numberBetween(1, 100),
            'preferences_id' => $this->faker->numberBetween(1, 100),
        ];
    }
}
