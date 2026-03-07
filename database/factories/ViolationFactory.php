<?php

namespace Database\Factories;

use App\Enums\ViolationOutcome;
use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Violation>
 */
class ViolationFactory extends Factory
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
            'violation_date' => fake()->date(),
            'violation_type' => fake()->randomElement(['Illegal Parking', 'No Helmet', 'Reckless Driving', 'Overloading', 'Counterflow']),
            'vehicle_type' => fake()->optional()->randomElement(['Motorcycle', 'Car', 'Truck', 'Tricycle', 'Van']),
            'plate_number' => fake()->optional()->bothify('???-####'),
            'location' => fake()->streetAddress(),
            'barangay_id' => Barangay::factory(),
            'operator_id' => Operator::factory(),
            'enforcer_name' => fake()->optional()->name(),
            'has_ovr' => fake()->boolean(),
            'ovr_number' => fake()->optional()->numerify('OVR-####'),
            'action_taken' => fake()->optional()->sentence(),
            'outcome' => fake()->optional()->randomElement(ViolationOutcome::cases()),
            'created_by' => User::factory(),
        ];
    }
}
