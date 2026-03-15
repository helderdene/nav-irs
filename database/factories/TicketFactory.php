<?php

namespace Database\Factories;

use App\Enums\TicketSourceType;
use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tracking_number' => 'NVT-'.strtoupper(fake()->bothify('??????')),
            'ticketable_type' => 'violation',
            'ticketable_id' => Violation::factory(),
            'status' => TicketStatus::Open,
            'source_type' => fake()->randomElement(TicketSourceType::cases()),
            'created_by' => User::factory(),
        ];
    }

    /**
     * Indicate the ticket is assigned.
     */
    public function assigned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Assigned,
            'assigned_at' => now(),
            'department_id' => Department::factory(),
        ]);
    }

    /**
     * Indicate the ticket is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::InProgress,
            'assigned_at' => now()->subHour(),
            'department_id' => Department::factory(),
        ]);
    }

    /**
     * Indicate the ticket is resolved.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Resolved,
            'assigned_at' => now()->subHours(2),
            'resolved_at' => now(),
            'resolution_notes' => fake()->sentence(),
            'department_id' => Department::factory(),
        ]);
    }

    /**
     * Indicate the ticket is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Closed,
            'assigned_at' => now()->subHours(3),
            'resolved_at' => now()->subHour(),
            'closed_at' => now(),
            'resolution_notes' => fake()->sentence(),
            'department_id' => Department::factory(),
        ]);
    }

    /**
     * Indicate the ticket has a department assigned.
     */
    public function withDepartment(): static
    {
        return $this->state(fn (array $attributes) => [
            'department_id' => Department::factory(),
        ]);
    }

    /**
     * Indicate the ticket has reporter information.
     */
    public function withReporter(): static
    {
        return $this->state(fn (array $attributes) => [
            'reporter_name' => fake()->name(),
            'reporter_phone' => fake()->numerify('09#########'),
        ]);
    }
}
