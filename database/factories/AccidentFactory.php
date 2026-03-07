<?php

namespace Database\Factories;

use App\Enums\AccidentPartyType;
use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Accident>
 */
class AccidentFactory extends Factory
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
            'accident_date' => fake()->date(),
            'party_type' => fake()->randomElement(AccidentPartyType::cases()),
            'vehicles_involved' => fake()->optional()->numberBetween(1, 5),
            'location' => fake()->streetAddress(),
            'barangay_id' => Barangay::factory(),
            'operator_id' => Operator::factory(),
            'ovr_number' => fake()->optional()->numerify('OVR-####'),
            'created_by' => User::factory(),
        ];
    }
}
