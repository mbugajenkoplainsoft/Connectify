<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'last_active_at' => $this->faker->dateTime()->format('Y-m-d H:i:s'),
            'remember_token' => $this->faker->sentence(3),
            'deactivated_at' => $this->faker->dateTime()->format('Y-m-d H:i:s'),
        ];
    }
}
