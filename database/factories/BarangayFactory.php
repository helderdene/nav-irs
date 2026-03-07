<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Barangay>
 */
class BarangayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'captain_name' => fake()->name(),
            'zone' => fake()->randomElement(['Zone 1', 'Zone 2', 'Zone 3', null]),
            'is_active' => true,
        ];
    }
}
