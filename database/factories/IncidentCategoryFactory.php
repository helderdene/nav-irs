<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\IncidentCategory>
 */
class IncidentCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'icon' => fake()->randomElement(['Shield', 'Leaf', 'Headset', 'AlertTriangle', 'Zap']),
            'color' => fake()->randomElement(['blue', 'green', 'purple', 'red', 'yellow']),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
