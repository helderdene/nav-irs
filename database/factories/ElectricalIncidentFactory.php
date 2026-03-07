<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ElectricalIncident>
 */
class ElectricalIncidentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'doc_number' => fake()->unique()->numerify('######-####'),
            'incident_date' => fake()->date(),
            'location' => fake()->streetAddress(),
            'barangay_id' => Barangay::factory(),
            'operator_id' => Operator::factory(),
            'action_taken' => fake()->optional()->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
