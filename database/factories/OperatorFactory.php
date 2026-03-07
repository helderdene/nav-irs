<?php

namespace Database\Factories;

use App\Enums\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Operator>
 */
class OperatorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'badge_number' => fake()->unique()->numerify('CCTV-####'),
            'team' => fake()->randomElement(['Alpha', 'Bravo', 'Charlie', 'Delta']),
            'shift' => fake()->randomElement(Shift::cases()),
            'is_active' => true,
        ];
    }
}
