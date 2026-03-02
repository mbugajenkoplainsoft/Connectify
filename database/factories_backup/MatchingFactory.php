<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Matching>
 */
class MatchingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id_1' => $this->faker->numberBetween(1, 100),
            'user_id_2' => $this->faker->numberBetween(1, 100),
            'status' => null,
            'matched_at' => $this->faker->dateTime()->format('Y-m-d H:i:s'),
            'initiated_at' => $this->faker->dateTime()->format('Y-m-d H:i:s'),
            'match_points' => null,
        ];
    }
}
