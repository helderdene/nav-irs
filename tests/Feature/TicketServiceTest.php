<?php

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Models\Violation;
use App\Services\TicketService;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->service = app(TicketService::class);
});

// --- create() tests ---

test('create() returns ticket with Open status and valid tracking number', function () {
    $violation = Violation::factory()->create();

    $ticket = $this->service->create($violation, [
        'source_type' => 'cctv',
    ], $this->user);

    expect($ticket)->toBeInstanceOf(Ticket::class)
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->tracking_number)->toMatch('/^NVT-[A-HJ-NP-Z2-9]{6}$/')
        ->and($ticket->ticketable_id)->toBe($violation->id)
        ->and($ticket->ticketable_type)->toBe('violation')
        ->and($ticket->source_type->value)->toBe('cctv')
        ->and($ticket->created_by)->toBe($this->user->id);
});

test('create() records initial status history with null from_status', function () {
    $violation = Violation::factory()->create();

    $ticket = $this->service->create($violation, [
        'source_type' => 'cctv',
    ], $this->user);

    $history = TicketStatusHistory::where('ticket_id', $ticket->id)->first();

    expect($history)->not->toBeNull()
        ->and($history->from_status)->toBeNull()
        ->and($history->to_status)->toBe('open')
        ->and($history->changed_by)->toBe($this->user->id)
        ->and($history->note)->toBe('Ticket created');
});

test('create() stores reporter info when provided', function () {
    $violation = Violation::factory()->create();

    $ticket = $this->service->create($violation, [
        'source_type' => 'public',
        'reporter_name' => 'Juan Dela Cruz',
        'reporter_phone' => '09171234567',
    ], $this->user);

    expect($ticket->reporter_name)->toBe('Juan Dela Cruz')
        ->and($ticket->reporter_phone)->toBe('09171234567');
});

// --- transition() tests ---

test('transition() moves Open to Assigned', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    $result = $this->service->transition($ticket, TicketStatus::Assigned, $this->user);

    expect($result->status)->toBe(TicketStatus::Assigned);
});

test('transition() moves Assigned to InProgress', function () {
    $ticket = Ticket::factory()->assigned()->create();

    $result = $this->service->transition($ticket, TicketStatus::InProgress, $this->user);

    expect($result->status)->toBe(TicketStatus::InProgress);
});

test('transition() moves InProgress to Resolved with note', function () {
    $ticket = Ticket::factory()->inProgress()->create();

    $result = $this->service->transition(
        $ticket, TicketStatus::Resolved, $this->user, 'Issue resolved by inspection'
    );

    expect($result->status)->toBe(TicketStatus::Resolved)
        ->and($result->resolution_notes)->toBe('Issue resolved by inspection');
});

test('transition() moves Resolved to Closed', function () {
    $ticket = Ticket::factory()->resolved()->create();

    $result = $this->service->transition($ticket, TicketStatus::Closed, $this->user);

    expect($result->status)->toBe(TicketStatus::Closed);
});

test('transition() throws ValidationException for invalid transition', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    expect(fn () => $this->service->transition($ticket, TicketStatus::Resolved, $this->user))
        ->toThrow(ValidationException::class);
});

test('transition() throws ValidationException when resolving without notes', function () {
    $ticket = Ticket::factory()->inProgress()->create();

    expect(fn () => $this->service->transition($ticket, TicketStatus::Resolved, $this->user))
        ->toThrow(ValidationException::class);
});

test('transition() sets assigned_at when transitioning to Assigned', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    $result = $this->service->transition($ticket, TicketStatus::Assigned, $this->user);

    expect($result->assigned_at)->not->toBeNull();
});

test('transition() sets resolved_at and resolution_notes when resolving', function () {
    $ticket = Ticket::factory()->inProgress()->create();

    $result = $this->service->transition(
        $ticket, TicketStatus::Resolved, $this->user, 'Fixed the problem'
    );

    expect($result->resolved_at)->not->toBeNull()
        ->and($result->resolution_notes)->toBe('Fixed the problem');
});

test('transition() sets closed_at when closing', function () {
    $ticket = Ticket::factory()->resolved()->create();

    $result = $this->service->transition($ticket, TicketStatus::Closed, $this->user);

    expect($result->closed_at)->not->toBeNull();
});

test('transition() creates status history record', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    $this->service->transition($ticket, TicketStatus::Assigned, $this->user, 'Assigning');

    $history = TicketStatusHistory::where('ticket_id', $ticket->id)
        ->where('to_status', 'assigned')
        ->first();

    expect($history)->not->toBeNull()
        ->and($history->from_status)->toBe('open')
        ->and($history->to_status)->toBe('assigned')
        ->and($history->note)->toBe('Assigning')
        ->and($history->changed_by)->toBe($this->user->id);
});

test('transition() logs status change in activity log', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);

    $this->service->transition($ticket, TicketStatus::Assigned, $this->user);

    $activity = Activity::where('subject_type', 'ticket')
        ->where('subject_id', $ticket->id)
        ->where('event', 'updated')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->properties['old']['status'])->toBe('open')
        ->and($activity->properties['attributes']['status'])->toBe('assigned');
});

// --- assignDepartment() tests ---

test('assignDepartment() sets department and auto-transitions Open to Assigned', function () {
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
    $department = Department::factory()->create();

    $result = $this->service->assignDepartment($ticket, $department, $this->user);

    expect($result->department_id)->toBe($department->id)
        ->and($result->status)->toBe(TicketStatus::Assigned)
        ->and($result->assigned_at)->not->toBeNull();
});

test('assignDepartment() sets department without transition when already Assigned', function () {
    $oldDepartment = Department::factory()->create();
    $newDepartment = Department::factory()->create();
    $ticket = Ticket::factory()->assigned()->create(['department_id' => $oldDepartment->id]);

    $result = $this->service->assignDepartment($ticket, $newDepartment, $this->user);

    expect($result->department_id)->toBe($newDepartment->id)
        ->and($result->status)->toBe(TicketStatus::Assigned);
});
