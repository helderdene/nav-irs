<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Apprehension>
 */
class ApprehensionFactory extends Factory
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
            'apprehension_date' => fake()->date(),
            'violation_type' => fake()->randomElement(['No License', 'Expired Registration', 'Illegal Parking', 'Reckless Driving']),
            'plate_number' => fake()->optional()->bothify('???-####'),
            'ovr_number' => fake()->optional()->numerify('OVR-####'),
            'location' => fake()->streetAddress(),
            'barangay_id' => Barangay::factory(),
            'operator_id' => Operator::factory(),
            'ctpmo_name' => fake()->optional()->name(),
            'created_by' => User::factory(),
        ];
    }
}
