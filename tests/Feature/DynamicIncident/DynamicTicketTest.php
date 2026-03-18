<?php

use App\Enums\TicketStatus;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');

    $this->admin = User::factory()->create(['name' => 'Admin User']);
    $this->admin->assignRole('admin');

    $this->operator = Operator::factory()->create(['is_active' => true]);

    $this->category = IncidentCategory::factory()->create([
        'name' => 'Operations',
        'color' => 'blue',
        'sort_order' => 1,
    ]);

    $this->incidentType = IncidentType::factory()->create([
        'name' => 'Violation w/ OVR',
        'slug' => 'violation-w-ovr',
        'icon' => 'AlertTriangle',
        'incident_category_id' => $this->category->id,
        'sort_order' => 1,
        'is_active' => true,
    ]);
});

test('it creates a ticket for a dynamic incident type', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $service = app(TicketService::class);
    $ticket = $service->create($incident, [
        'source_type' => 'cctv',
    ], $this->admin);

    expect($ticket)->toBeInstanceOf(Ticket::class)
        ->and($ticket->ticketable_type)->toBe('incident')
        ->and($ticket->ticketable_id)->toBe($incident->id)
        ->and($ticket->status)->toBe(TicketStatus::Open);
});

test('it shows dynamic incident type label on ticket listing', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
    ]);

    $this->actingAs($this->admin)
        ->get('/tickets')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('tickets/Index')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.incident_type_label', 'Violation w/ OVR')
        );
});

test('it filters ticket listing by dynamic incident type slug', function () {
    $typeB = IncidentType::factory()->create([
        'name' => 'Accident',
        'slug' => 'accident',
        'incident_category_id' => $this->category->id,
        'is_active' => true,
    ]);

    $incidentA = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $incidentB = Incident::factory()->create([
        'incident_type_id' => $typeB->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Ticket::factory()->count(2)->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incidentA->id,
    ]);

    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incidentB->id,
    ]);

    $this->actingAs($this->admin)
        ->get('/tickets?incident_type=violation-w-ovr')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('tickets.data', 2)
        );
});

test('it does not sync incident custom fields on ticket resolution', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
        'custom_fields' => ['description' => 'Original value'],
        'notes' => null,
    ]);

    $ticket = Ticket::factory()->inProgress()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
    ]);

    $this->actingAs($this->admin)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'resolved',
        'note' => 'Resolved via inspection',
    ]);

    $incident->refresh();
    expect($incident->custom_fields)->toBe(['description' => 'Original value']);
    expect($incident->notes)->toContain("Ticket {$ticket->tracking_number}");
    expect($incident->notes)->toContain('Resolved');
});

test('it appends note to incident on ticket status change', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
        'notes' => 'Existing note',
    ]);

    $ticket = Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Open,
    ]);

    $service = app(TicketService::class);
    $service->transition($ticket, TicketStatus::Assigned, $this->admin, 'Assigning to dept');

    $incident->refresh();
    expect($incident->notes)->toContain('Existing note');
    expect($incident->notes)->toContain("[Ticket {$ticket->tracking_number}]");
    expect($incident->notes)->toContain('Assigned');
});

test('it exports tickets with dynamic type labels', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
    ]);

    $this->actingAs($this->admin)
        ->get('/tickets/export')
        ->assertSuccessful();
});

test('it shows dynamic type options in filter dropdown', function () {
    $typeB = IncidentType::factory()->create([
        'name' => 'Accident',
        'slug' => 'accident',
        'incident_category_id' => $this->category->id,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    IncidentType::factory()->inactive()->create([
        'name' => 'Inactive Type',
        'slug' => 'inactive-type',
        'incident_category_id' => $this->category->id,
    ]);

    $this->actingAs($this->admin)
        ->get('/tickets')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidentTypes', 2)
            ->where('incidentTypes.0.value', 'violation-w-ovr')
            ->where('incidentTypes.0.label', 'Violation w/ OVR')
            ->where('incidentTypes.1.value', 'accident')
            ->where('incidentTypes.1.label', 'Accident')
        );
});
