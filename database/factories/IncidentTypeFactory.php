<?php

namespace Database\Factories;

use App\Models\IncidentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\IncidentType>
 */
class IncidentTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'icon' => fake()->randomElement(['FileWarning', 'AlertTriangle', 'Car', 'ShieldAlert', 'Trash2', 'Zap', 'FileSearch']),
            'incident_category_id' => IncidentCategory::factory(),
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
            'allowed_roles' => ['admin', 'operator'],
            'field_schema' => [
                ['key' => 'description', 'type' => 'textarea', 'label' => 'Description', 'required' => true, 'sort_order' => 1],
            ],
            'doc_number_suffix' => null,
            'doc_number_module' => null,
        ];
    }

    /**
     * Indicate the incident type is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
