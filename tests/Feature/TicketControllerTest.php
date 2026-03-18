<?php

use App\Enums\CctvRequestResult;
use App\Enums\CctvRequestStatus;
use App\Enums\TicketStatus;
use App\Enums\ViolationOutcome;
use App\Models\CctvRequest;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\SmsLog;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Violation;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');

    $this->operator = User::factory()->create();
    $this->operator->assignRole('operator');

    $this->department = Department::factory()->create(['is_active' => true]);

    $this->enforcer = User::factory()->create(['department_id' => $this->department->id]);
    $this->enforcer->assignRole('enforcer');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');
});

// --- index() tests ---

test('operator can GET /tickets and receives paginated Inertia response', function () {
    Ticket::factory()->count(3)->create();

    $response = $this->actingAs($this->operator)->get('/tickets');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('tickets/Index')
        ->has('tickets.data', 3)
        ->has('filters')
        ->has('canSeePhone')
        ->has('departments')
        ->has('statuses')
        ->has('incidentTypes')
    );
});

test('enforcer with department_id sees only their department tickets', function () {
    Ticket::factory()->count(2)->create(['department_id' => $this->department->id]);
    Ticket::factory()->count(3)->create(['department_id' => Department::factory()->create()->id]);

    $response = $this->actingAs($this->enforcer)->get('/tickets');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('tickets/Index')
        ->has('tickets.data', 2)
    );
});

test('enforcer without department_id sees empty list with flag', function () {
    $enforcerNoDept = User::factory()->create(['department_id' => null]);
    $enforcerNoDept->assignRole('enforcer');

    Ticket::factory()->count(3)->create();

    $response = $this->actingAs($enforcerNoDept)->get('/tickets');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('tickets/Index')
        ->has('tickets.data', 0)
        ->where('enforcerNoDepartment', true)
    );
});

// --- show() tests ---

test('operator can GET /tickets/{ticket} and receives ticket with timeline and canSeePhone=true', function () {
    $ticket = Ticket::factory()->withReporter()->create();

    $response = $this->actingAs($this->operator)->get("/tickets/{$ticket->id}");

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('tickets/Show')
        ->has('ticket')
        ->has('ticket.timeline')
        ->where('canSeePhone', true)
        ->where('canAssign', true)
        ->where('canTransition', true)
    );
});

test('enforcer GET /tickets/{ticket} for own department succeeds', function () {
    $ticket = Ticket::factory()->assigned()->create(['department_id' => $this->department->id]);

    $response = $this->actingAs($this->enforcer)->get("/tickets/{$ticket->id}");

    $response->assertSuccessful();
});

test('enforcer GET /tickets/{ticket} for other department returns 403', function () {
    $otherDept = Department::factory()->create();
    $ticket = Ticket::factory()->assigned()->create(['department_id' => $otherDept->id]);

    $response = $this->actingAs($this->enforcer)->get("/tickets/{$ticket->id}");

    $response->assertForbidden();
});

test('viewer GET /tickets/{ticket} receives canSeePhone=false', function () {
    $ticket = Ticket::factory()->withReporter()->create();

    $response = $this->actingAs($this->viewer)->get("/tickets/{$ticket->id}");

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->where('canSeePhone', false)
        ->where('canTransition', false)
    );
});

test('operator GET /tickets/{ticket} includes canSendSms, smsLogs, and smsMessagePreview props', function () {
    $ticket = Ticket::factory()->withReporter()->create();
    SmsLog::factory()->create(['ticket_id' => $ticket->id]);

    $response = $this->actingAs($this->operator)->get("/tickets/{$ticket->id}");

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->where('canSendSms', true)
        ->has('smsLogs', 1)
        ->has('smsMessagePreview')
    );
});

test('viewer GET /tickets/{ticket} has canSendSms=false and empty smsLogs', function () {
    $ticket = Ticket::factory()->withReporter()->create();
    SmsLog::factory()->create(['ticket_id' => $ticket->id]);

    $response = $this->actingAs($this->viewer)->get("/tickets/{$ticket->id}");

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->where('canSendSms', false)
        ->has('smsLogs', 0)
    );
});

// --- assign() tests ---

test('operator can PATCH /tickets/{ticket}/assign with department_id and ticket transitions Open to Assigned', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
    $dept = Department::factory()->create();

    $response = $this->actingAs($this->operator)->patch("/tickets/{$ticket->id}/assign", [
        'department_id' => $dept->id,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $ticket->refresh();
    expect($ticket->department_id)->toBe($dept->id)
        ->and($ticket->status)->toBe(TicketStatus::Assigned);
});

test('enforcer cannot PATCH /tickets/{ticket}/assign', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
    $dept = Department::factory()->create();

    $response = $this->actingAs($this->enforcer)->patch("/tickets/{$ticket->id}/assign", [
        'department_id' => $dept->id,
    ]);

    $response->assertForbidden();
});

// --- transition() tests ---

test('enforcer can PATCH /tickets/{ticket}/transition with status=in_progress', function () {
    $ticket = Ticket::factory()->assigned()->create(['department_id' => $this->department->id]);

    $response = $this->actingAs($this->enforcer)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'in_progress',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::InProgress);
});

test('enforcer can PATCH /tickets/{ticket}/transition with status=resolved and required note', function () {
    $ticket = Ticket::factory()->inProgress()->create(['department_id' => $this->department->id]);

    $response = $this->actingAs($this->enforcer)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'resolved',
        'note' => 'Issue resolved by inspection',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::Resolved);
});

test('PATCH transition without note when resolving returns 422', function () {
    $ticket = Ticket::factory()->inProgress()->create();

    $response = $this->actingAs($this->operator)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'resolved',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors('note');
});

test('viewer cannot PATCH /tickets/{ticket}/transition', function () {
    $ticket = Ticket::factory()->assigned()->create();

    $response = $this->actingAs($this->viewer)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'in_progress',
    ]);

    $response->assertForbidden();
});

// --- export() tests ---

test('GET /tickets/export returns xlsx download', function () {
    Ticket::factory()->count(3)->create();

    $response = $this->actingAs($this->operator)->get('/tickets/export');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))
        ->toContain('spreadsheetml');
});

// --- filter tests ---

test('filters correctly scope results by status', function () {
    Ticket::factory()->create(['status' => TicketStatus::Open]);
    Ticket::factory()->assigned()->create();

    $response = $this->actingAs($this->operator)->get('/tickets?status=open');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->has('tickets.data', 1)
    );
});

test('filters correctly scope results by department_id', function () {
    $dept = Department::factory()->create();
    Ticket::factory()->count(2)->create(['department_id' => $dept->id]);
    Ticket::factory()->create(['department_id' => Department::factory()->create()->id]);

    $response = $this->actingAs($this->operator)->get("/tickets?department_id={$dept->id}");

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->has('tickets.data', 2)
    );
});

test('filters correctly scope results by date range', function () {
    Ticket::factory()->create(['created_at' => '2026-03-10']);
    Ticket::factory()->create(['created_at' => '2026-03-15']);
    Ticket::factory()->create(['created_at' => '2026-01-01']);

    $response = $this->actingAs($this->operator)->get('/tickets?date_from=2026-03-01&date_to=2026-03-31');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->has('tickets.data', 2)
    );
});

test('filters correctly scope results by incident_type slug', function () {
    $category = IncidentCategory::factory()->create();
    $typeA = IncidentType::factory()->create([
        'name' => 'Violation w/ OVR',
        'slug' => 'violation-w-ovr',
        'incident_category_id' => $category->id,
        'is_active' => true,
    ]);
    $typeB = IncidentType::factory()->create([
        'name' => 'Accident',
        'slug' => 'accident',
        'incident_category_id' => $category->id,
        'is_active' => true,
    ]);

    $incidentA = Incident::factory()->create(['incident_type_id' => $typeA->id]);
    $incidentB = Incident::factory()->create(['incident_type_id' => $typeB->id]);

    Ticket::factory()->count(2)->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incidentA->id,
    ]);
    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incidentB->id,
    ]);

    $response = $this->actingAs($this->operator)->get('/tickets?incident_type=violation-w-ovr');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->has('tickets.data', 2)
    );
});

// --- incident sync tests ---

test('resolving a ticket appends note to linked Violation without changing outcome', function () {
    $violation = Violation::factory()->create(['outcome' => ViolationOutcome::Pending, 'notes' => 'Original note']);
    $ticket = Ticket::factory()->inProgress()->create([
        'ticketable_type' => 'violation',
        'ticketable_id' => $violation->id,
    ]);

    $this->actingAs($this->operator)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'resolved',
        'note' => 'Issue fixed',
    ]);

    $violation->refresh();
    expect($violation->outcome)->toBe(ViolationOutcome::Pending);
    expect($violation->notes)->toContain('Original note');
    expect($violation->notes)->toContain("Ticket {$ticket->tracking_number}");
    expect($violation->notes)->toContain('Resolved');
});

test('resolving a ticket appends note to linked CctvRequest without changing status', function () {
    $cctvRequest = CctvRequest::factory()->create(['status' => CctvRequestStatus::Approved, 'result' => CctvRequestResult::Pending, 'remarks' => null]);
    $ticket = Ticket::factory()->inProgress()->create([
        'ticketable_type' => 'cctv_request',
        'ticketable_id' => $cctvRequest->id,
    ]);

    $this->actingAs($this->operator)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'resolved',
        'note' => 'Footage reviewed',
    ]);

    $cctvRequest->refresh();
    expect($cctvRequest->status)->toBe(CctvRequestStatus::Approved);
    expect($cctvRequest->result)->toBe(CctvRequestResult::Pending);
    expect($cctvRequest->remarks)->toContain("Ticket {$ticket->tracking_number}");
    expect($cctvRequest->remarks)->toContain('Resolved');
});

test('non-resolve transitions append note to incident without changing status', function () {
    $violation = Violation::factory()->create(['outcome' => ViolationOutcome::Pending, 'notes' => null]);
    $ticket = Ticket::factory()->assigned()->create([
        'ticketable_type' => 'violation',
        'ticketable_id' => $violation->id,
    ]);

    $this->actingAs($this->operator)->patch("/tickets/{$ticket->id}/transition", [
        'status' => 'in_progress',
    ]);

    $violation->refresh();
    expect($violation->outcome)->toBe(ViolationOutcome::Pending);
    expect($violation->notes)->toContain("Ticket {$ticket->tracking_number}");
    expect($violation->notes)->toContain('In Progress');
});
