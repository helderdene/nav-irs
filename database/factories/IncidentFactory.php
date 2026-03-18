<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incident_type_id' => IncidentType::factory(),
            'doc_number' => fake()->unique()->numerify('######-####'),
            'date' => fake()->date(),
            'time' => fake()->time('H:i'),
            'location' => fake()->streetAddress(),
            'barangay_id' => Barangay::factory(),
            'operator_id' => Operator::factory(),
            'notes' => fake()->optional()->sentence(),
            'created_by' => User::factory(),
            'custom_fields' => null,
        ];
    }
}
