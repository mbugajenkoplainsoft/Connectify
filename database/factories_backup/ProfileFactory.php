<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Profile>
 */
class ProfileFactory extends Factory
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
            'username' => $this->faker->userName(),
            'display_name' => $this->faker->name(),
            'biography' => $this->faker->sentence(),
            'birthdate' => $this->faker->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d H:i:s'),
            'gender' => $this->faker->numberBetween(0,2),
            'pronouns' => $this->faker->randomElement(['he/him','she/her','they/them']),
            'location' => $this->faker->city(),
            'mbti_id' => $this->faker->numberBetween(1, 100),
            'horoscope_id' => $this->faker->numberBetween(1, 100),
            'interests_user_id' => null,
        ];
    }
}
