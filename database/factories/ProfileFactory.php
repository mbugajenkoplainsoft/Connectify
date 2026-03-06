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
            'user_id' => $this->faker->numberBetween(1, 10),
            'username' => $this->faker->userName(),
            'display_name' => $this->faker->name(),
            'biography' => $this->faker->sentence(3),
            'birthdate' => $this->faker->dateTime()->format('Y-m-d H:i:s'),
            'gender' => $this->faker->numberBetween(0, 3),
            'pronouns' => $this->faker->sentence(3),
            'location' => $this->faker->sentence(3),
            'mbti_id' => $this->faker->numberBetween(1, 10),
            'horoscope_id' => $this->faker->numberBetween(1, 10),
            'interests_user_id' => $this->faker->numberBetween(1, 10),
            'match_weight_interests' => 70,
            'match_weight_mbti' => 20,
            'match_weight_zodiac' => 10,
        ];
    }
}
