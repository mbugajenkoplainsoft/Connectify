<?php

namespace Database\Factories;

use App\Models\User;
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
            'user_id' => User::factory(),
            'dark_mode' => $this->faker->boolean(),
            'high_contrast' => $this->faker->boolean(20),
            'reduce_motion' => $this->faker->boolean(15),
            'font_size' => $this->faker->randomElement(['sm', 'md', 'lg', 'xl']),
            'profile_visibility' => $this->faker->randomElement(['public', 'matches_only', 'private']),
            'allow_data_export' => $this->faker->boolean(90),
            'allow_profile_deactivation' => true,
            'allow_profile_deletion' => true,
        ];
    }
}
