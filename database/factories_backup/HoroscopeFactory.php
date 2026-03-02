<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Horoscope>
 */
class HoroscopeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hs_id' => $this->faker->numberBetween(1, 100),
            'ht_id' => $this->faker->numberBetween(1, 100),
        ];
    }
}
