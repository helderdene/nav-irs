<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'abbreviation' => strtoupper(fake()->unique()->lexify('???')),
            'phone' => fake()->optional()->phoneNumber(),
            'head_name' => fake()->optional()->name(),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
