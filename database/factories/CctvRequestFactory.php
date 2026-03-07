<?php

namespace Database\Factories;

use App\Enums\CctvRequestResult;
use App\Enums\CctvRequestStatus;
use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CctvRequest>
 */
class CctvRequestFactory extends Factory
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
            'request_date' => fake()->date(),
            'case_type' => fake()->randomElement(['Theft', 'Robbery', 'Assault', 'Missing Person', 'Vehicular Accident', 'Other']),
            'case_type_other' => null,
            'requesting_party' => fake()->name(),
            'location' => fake()->streetAddress(),
            'barangay_id' => Barangay::factory(),
            'operator_id' => Operator::factory(),
            'result' => fake()->randomElement(CctvRequestResult::cases()),
            'remarks' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(CctvRequestStatus::cases()),
            'csp_number' => fake()->optional()->numerify('CSP-####'),
            'approved_by' => null,
            'approved_at' => null,
            'created_by' => User::factory(),
        ];
    }
}
