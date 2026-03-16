<?php

use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\Operator;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');

    $this->operator = Operator::factory()->create();
    $this->barangay = Barangay::factory()->create();
});

function validIncidentData(array $overrides = []): array
{
    return array_merge([
        'doc_number' => '030826-0001',
        'date' => '2026-03-08',
        'time' => '1430H',
        'location' => 'Main Street corner Rizal Ave',
        'barangay_id' => null,
        'operator_id' => null,
        'notes' => 'Test notes',
    ], $overrides);
}

// -- Type: request (CCTV Request) --

test('POST /incidents with type request creates a cctv_requests record', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('cctv-requests.index'));

    $record = CctvRequest::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->doc_number)->toBe('030826-0001')
        ->and($record->request_date->format('Y-m-d'))->toBe('2026-03-08')
        ->and($record->time)->toBe('1430H')
        ->and($record->case_type)->toBe('Theft')
        ->and($record->location)->toBe('Main Street corner Rizal Ave')
        ->and($record->barangay_id)->toBe($this->barangay->id)
        ->and($record->operator_id)->toBe($this->operator->id)
        ->and($record->remarks)->toBe('Test notes')
        ->and($record->status->value)->toBe('open')
        ->and($record->created_by)->toBe($user->id);
});

// -- Type: vio-ovr (Violation with OVR) --

test('POST /incidents with type vio-ovr creates a violations record with has_ovr true', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'vio-ovr',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'violation_type' => 'Illegal Parking',
        'ctpmo_name' => 'Officer Santos',
        'ovr_number' => 'NV-0001234',
        'vehicle_type' => 'Single Motor',
        'plate_number' => 'ABC-1234',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('violations.index'));

    $record = Violation::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->has_ovr)->toBeTrue()
        ->and($record->enforcer_name)->toBe('Officer Santos')
        ->and($record->violation_date->format('Y-m-d'))->toBe('2026-03-08')
        ->and($record->ovr_number)->toBe('NV-0001234')
        ->and($record->violation_type)->toBe('Illegal Parking')
        ->and($record->time)->toBe('1430H')
        ->and($record->notes)->toBe('Test notes')
        ->and($record->created_by)->toBe($user->id);
});

// -- Type: vio-no-ovr (Violation without OVR) --

test('POST /incidents with type vio-no-ovr creates a violations record with has_ovr false', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'vio-no-ovr',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'violation_type' => 'No Helmet',
        'action_taken' => 'Warned the driver',
        'outcome' => 'Resolved',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('violations.index'));

    $record = Violation::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->has_ovr)->toBeFalse()
        ->and($record->action_taken)->toBe('Warned the driver')
        ->and($record->outcome->value)->toBe('Resolved')
        ->and($record->created_by)->toBe($user->id);
});

// -- Type: accident --

test('POST /incidents with type accident creates an accidents record', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'accident',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'party_type' => 'Individual',
        'vehicles' => '2 Single Motor',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('accidents.index'));

    $record = Accident::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->accident_date->format('Y-m-d'))->toBe('2026-03-08')
        ->and($record->party_type->value)->toBe('Individual')
        ->and($record->vehicles_involved)->toBe('2 Single Motor')
        ->and($record->time)->toBe('1430H')
        ->and($record->notes)->toBe('Test notes')
        ->and($record->created_by)->toBe($user->id);
});

// -- Type: apprehension --

test('POST /incidents with type apprehension creates an apprehensions record', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'apprehension',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'violation_type' => 'No License',
        'plate_number' => 'XYZ-5678',
        'ctpmo_name' => 'Officer Reyes',
        'ovr_number' => 'NV-0005678',
        'vehicle_type' => 'Tricycle',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('apprehensions.index'));

    $record = Apprehension::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->apprehension_date->format('Y-m-d'))->toBe('2026-03-08')
        ->and($record->ctpmo_name)->toBe('Officer Reyes')
        ->and($record->plate_number)->toBe('XYZ-5678')
        ->and($record->ovr_number)->toBe('NV-0005678')
        ->and($record->vehicle_type)->toBe('Tricycle')
        ->and($record->time)->toBe('1430H')
        ->and($record->notes)->toBe('Test notes')
        ->and($record->created_by)->toBe($user->id);
});

// -- Type: waste --

test('POST /incidents with type waste creates a waste_disposals record', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'waste',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'action_taken' => 'Coordinated with CENRO',
        'cleanup_datetime' => '2026-03-08 16:00:00',
        'cenro_notes' => 'Truck dispatched',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('waste-disposals.index'));

    $record = WasteDisposal::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->incident_date->format('Y-m-d'))->toBe('2026-03-08')
        ->and($record->action_taken)->toBe('Coordinated with CENRO')
        ->and($record->cleanup_at->format('Y-m-d H:i:s'))->toBe('2026-03-08 16:00:00')
        ->and($record->cenro_notes)->toBe('Truck dispatched')
        ->and($record->time)->toBe('1430H')
        ->and($record->notes)->toBe('Test notes')
        ->and($record->created_by)->toBe($user->id);
});

// -- Type: electrical --

test('POST /incidents with type electrical creates an electrical_incidents record', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'electrical',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'action_taken' => 'Reported to Meralco',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('electrical-incidents.index'));

    $record = ElectricalIncident::query()->first();

    expect($record)->not->toBeNull()
        ->and($record->incident_date->format('Y-m-d'))->toBe('2026-03-08')
        ->and($record->action_taken)->toBe('Reported to Meralco')
        ->and($record->time)->toBe('1430H')
        ->and($record->notes)->toBe('Test notes')
        ->and($record->created_by)->toBe($user->id);
});

// -- Role enforcement --

test('enforcer user POSTing type request gets 403 Forbidden', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'case_type' => 'Theft',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertForbidden();

    expect(CctvRequest::query()->count())->toBe(0);
});

test('enforcer user POSTing type vio-ovr succeeds', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $data = validIncidentData([
        'incident_type' => 'vio-ovr',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'violation_type' => 'No Helmet',
        'ovr_number' => 'NV-0001234',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('violations.index'));

    expect(Violation::query()->count())->toBe(1);
});

// -- GET /incidents/create --

test('GET /incidents/create returns Inertia page with expected props', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('incidents.create'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('incidents/Create')
            ->has('operators')
            ->has('barangays')
            ->has('docNumbers')
            ->has('allowedTypes')
            ->has('caseTypes')
        );
});

// -- Validation --

test('validation rejects missing required fields for request type', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->post(route('incidents.store'), [
            'incident_type' => 'request',
            'doc_number' => '030826-0001',
        ])
        ->assertSessionHasErrors(['date', 'time', 'location', 'operator_id', 'case_type']);
});

test('validation rejects missing ovr_number for vio-ovr type', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'vio-ovr',
        'operator_id' => $this->operator->id,
        'violation_type' => 'No Helmet',
        // ovr_number intentionally missing
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertSessionHasErrors(['ovr_number']);
});

// -- Redirect with flash --

test('after save redirects to correct module route with highlight flash', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
    ]);

    $response = $this->actingAs($user)
        ->post(route('incidents.store'), $data);

    $response->assertRedirect(route('cctv-requests.index'))
        ->assertSessionHas('highlight')
        ->assertSessionHas('success');
});

// -- Ticket creation via reporter fields --

test('POST /incidents with source_type creates a ticket linked to the incident', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
        'source_type' => 'cctv',
        'reporter_name' => 'Juan Dela Cruz',
        'reporter_phone' => '09171234567',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('cctv-requests.index'));

    $record = CctvRequest::query()->first();
    $ticket = Ticket::query()->first();

    expect($ticket)->not->toBeNull()
        ->and($ticket->ticketable_id)->toBe($record->id)
        ->and($ticket->ticketable_type)->toBe('cctv_request')
        ->and($ticket->source_type->value)->toBe('cctv')
        ->and($ticket->reporter_name)->toBe('Juan Dela Cruz')
        ->and($ticket->reporter_phone)->toBe('09171234567')
        ->and($ticket->tracking_number)->toStartWith('NVT-');
});

test('POST /incidents without source_type creates no ticket', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertRedirect(route('cctv-requests.index'));

    expect(Ticket::query()->count())->toBe(0);
});

test('flash message includes tracking number when ticket is created', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
        'source_type' => 'public',
    ]);

    $response = $this->actingAs($user)
        ->post(route('incidents.store'), $data);

    $response->assertSessionHas('success', fn ($value) => str_contains($value, 'Ticket NVT-'));
});

test('flash message unchanged when no ticket is created', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
    ]);

    $response = $this->actingAs($user)
        ->post(route('incidents.store'), $data);

    $response->assertSessionHas('success', 'Incident logged successfully.');
});

test('validation requires source_type when reporter_name is filled', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
        'reporter_name' => 'Juan Dela Cruz',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertSessionHasErrors(['source_type']);
});

test('validation requires source_type when reporter_phone is filled', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validIncidentData([
        'incident_type' => 'request',
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'case_type' => 'Theft',
        'reporter_phone' => '09171234567',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store'), $data)
        ->assertSessionHasErrors(['source_type']);
});

test('GET /incidents/create returns sourceTypeOptions prop with 4 options', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('incidents.create'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('incidents/Create')
            ->has('sourceTypeOptions', 4)
        );
});
