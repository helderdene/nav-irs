<?php

use App\Enums\TicketStatus;
use App\Models\Barangay;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\Ticket;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');

    $this->admin = User::factory()->create(['name' => 'Admin User']);
    $this->admin->assignRole('admin');

    $this->operator = Operator::factory()->create(['is_active' => true]);
    $this->barangayA = Barangay::factory()->create(['name' => 'Alpha', 'is_active' => true]);
    $this->barangayB = Barangay::factory()->create(['name' => 'Bravo', 'is_active' => true]);
    $this->department = Department::factory()->create(['name' => 'Traffic', 'is_active' => true]);

    $this->category = IncidentCategory::factory()->create([
        'name' => 'Operations',
        'color' => 'blue',
        'sort_order' => 1,
    ]);

    $this->incidentType = IncidentType::factory()->create([
        'name' => 'Violation',
        'icon' => 'AlertTriangle',
        'incident_category_id' => $this->category->id,
        'sort_order' => 1,
        'is_active' => true,
    ]);
});

test('TKUI-04: dashboard includes ticketSummary with correct status counts', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    // 2 open tickets
    Ticket::factory()->count(2)->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Open,
        'created_at' => now(),
    ]);

    // 1 assigned ticket
    Ticket::factory()->assigned()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'department_id' => $this->department->id,
        'created_at' => now(),
    ]);

    // 1 in_progress ticket
    Ticket::factory()->inProgress()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'department_id' => $this->department->id,
        'created_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('ticketSummary')
            ->where('ticketSummary.open', 2)
            ->where('ticketSummary.assigned', 1)
            ->where('ticketSummary.in_progress', 1)
        );
});

test('TKUI-04: ticketSummary includes avg_resolution_hours from resolved tickets', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    // Resolved ticket: assigned 4 hours ago, resolved now -> 4 hours
    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Resolved,
        'department_id' => $this->department->id,
        'assigned_at' => now()->subHours(4),
        'resolved_at' => now(),
        'created_at' => now(),
    ]);

    // Resolved ticket: assigned 2 hours ago, resolved now -> 2 hours
    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Resolved,
        'department_id' => $this->department->id,
        'assigned_at' => now()->subHours(2),
        'resolved_at' => now(),
        'created_at' => now(),
    ]);

    // Average = (4 + 2) / 2 = 3.0
    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('ticketSummary.avg_resolution_hours', fn ($value) => (float) $value === 3.0)
        );
});

test('TKUI-04: ticketSummary returns 0 avg when no resolved tickets exist', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Open,
        'created_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('ticketSummary.avg_resolution_hours', 0)
        );
});

test('TKUI-04: ticketSummary respects year filter', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    // Current year ticket
    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Open,
        'created_at' => now(),
    ]);

    // Previous year ticket
    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Open,
        'created_at' => now()->subYear(),
    ]);

    $previousYear = now()->year - 1;

    $this->actingAs($this->admin)
        ->get(route('dashboard', ['year' => $previousYear]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('ticketSummary.open', 1)
        );
});

test('TKUI-04: ticketSummary respects barangay filter via morph relation', function () {
    $incidentA = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $incidentB = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayB->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Ticket::factory()->count(2)->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incidentA->id,
        'status' => TicketStatus::Open,
        'created_at' => now(),
    ]);

    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incidentB->id,
        'status' => TicketStatus::Open,
        'created_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard', ['barangay_id' => $this->barangayA->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('ticketSummary.open', 2)
        );
});

test('TKUI-04: departmentPerformance returns per-department metrics', function () {
    $deptA = $this->department;
    $deptB = Department::factory()->create(['name' => 'Safety', 'is_active' => true]);

    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    // 2 tickets for deptA (1 assigned, 1 resolved)
    Ticket::factory()->assigned()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'department_id' => $deptA->id,
        'created_at' => now(),
    ]);

    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'status' => TicketStatus::Resolved,
        'department_id' => $deptA->id,
        'assigned_at' => now()->subHours(3),
        'resolved_at' => now(),
        'created_at' => now(),
    ]);

    // 1 ticket for deptB
    Ticket::factory()->assigned()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
        'department_id' => $deptB->id,
        'created_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('departmentPerformance')
            ->where('departmentPerformance', fn ($data) => collect($data)->count() === 2
                && collect($data)->first(fn ($d) => $d['name'] === 'Traffic')['assigned_count'] === 2
                && collect($data)->first(fn ($d) => $d['name'] === 'Traffic')['resolved_count'] === 1
                && collect($data)->first(fn ($d) => $d['name'] === 'Safety')['assigned_count'] === 1
            )
        );
});

test('TKUI-04: departmentPerformance only visible for admin/operator roles', function () {
    $enforcerUser = User::factory()->create();
    $enforcerUser->assignRole('enforcer');

    // Enforcer sees the EnforcerDashboard, not the admin Dashboard
    $this->actingAs($enforcerUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('EnforcerDashboard')
            ->missing('departmentPerformance')
        );

    // Admin sees the full Dashboard with departmentPerformance
    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('departmentPerformance')
        );
});
