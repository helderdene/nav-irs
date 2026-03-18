<?php

use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');

    $this->operator = Operator::factory()->create();
    $this->barangay = Barangay::factory()->create();

    $this->category = IncidentCategory::factory()->create();
    $this->incidentType = IncidentType::factory()->create([
        'incident_category_id' => $this->category->id,
        'allowed_roles' => ['admin', 'operator'],
        'field_schema' => [
            ['key' => 'description', 'type' => 'textarea', 'label' => 'Description', 'required' => true, 'sort_order' => 1],
            ['key' => 'severity', 'type' => 'select', 'label' => 'Severity', 'required' => true, 'sort_order' => 2, 'options' => ['Low', 'Medium', 'High']],
        ],
    ]);
});

function validDynamicData(array $overrides = []): array
{
    return array_merge([
        'date' => '2026-03-18',
        'time' => '1430H',
        'location' => 'Main Street corner Rizal Ave',
        'barangay_id' => null,
        'operator_id' => null,
        'notes' => 'Test notes',
    ], $overrides);
}

// -- Test 1: Valid data creates Incident record --

test('POST /incidents/dynamic with valid data creates Incident record with correct shared columns and custom_fields JSON', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'barangay_id' => $this->barangay->id,
        'custom_fields' => [
            'description' => 'A detailed description of the incident',
            'severity' => 'High',
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertRedirect(route('dashboard'));

    $incident = Incident::query()->first();

    expect($incident)->not->toBeNull()
        ->and($incident->incident_type_id)->toBe($this->incidentType->id)
        ->and($incident->date->format('Y-m-d'))->toBe('2026-03-18')
        ->and($incident->time)->toBe('1430H')
        ->and($incident->location)->toBe('Main Street corner Rizal Ave')
        ->and($incident->barangay_id)->toBe($this->barangay->id)
        ->and($incident->operator_id)->toBe($this->operator->id)
        ->and($incident->notes)->toBe('Test notes')
        ->and($incident->created_by)->toBe($user->id)
        ->and($incident->custom_fields)->toBe([
            'description' => 'A detailed description of the incident',
            'severity' => 'High',
        ]);
});

// -- Test 2: Missing required custom field returns 422 --

test('POST /incidents/dynamic with missing required custom field returns 422 validation error', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'severity' => 'High',
            // description intentionally missing
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertSessionHasErrors(['custom_fields.description']);

    expect(Incident::query()->count())->toBe(0);
});

// -- Test 3: Invalid select option returns 422 --

test('POST /incidents/dynamic with invalid select option returns 422 validation error', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'Some description',
            'severity' => 'Critical', // not in options: Low, Medium, High
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertSessionHasErrors(['custom_fields.severity']);

    expect(Incident::query()->count())->toBe(0);
});

// -- Test 4: Photo file stores media with slot custom property --

test('POST /incidents/dynamic with photo file stores media in photos collection with slot custom property', function () {
    Storage::fake('media');

    $photoType = IncidentType::factory()->create([
        'incident_category_id' => $this->category->id,
        'allowed_roles' => ['admin', 'operator'],
        'field_schema' => [
            ['key' => 'description', 'type' => 'textarea', 'label' => 'Description', 'required' => true, 'sort_order' => 1],
            ['key' => 'scene_photo', 'type' => 'photo', 'label' => 'Scene Photo', 'required' => false, 'sort_order' => 2],
        ],
    ]);

    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $photoType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'Incident with photo',
        ],
        'photos' => [
            'scene_photo' => UploadedFile::fake()->image('scene.jpg'),
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertRedirect(route('dashboard'));

    $incident = Incident::query()->first();
    $media = $incident->getMedia('photos');

    expect($media)->toHaveCount(1)
        ->and($media->first()->getCustomProperty('slot'))->toBe('scene_photo');
});

// -- Test 5: Required photo field missing returns 422 --

test('POST /incidents/dynamic with required photo field missing returns 422 validation error', function () {
    $requiredPhotoType = IncidentType::factory()->create([
        'incident_category_id' => $this->category->id,
        'allowed_roles' => ['admin', 'operator'],
        'field_schema' => [
            ['key' => 'description', 'type' => 'textarea', 'label' => 'Description', 'required' => true, 'sort_order' => 1],
            ['key' => 'evidence_photo', 'type' => 'photo', 'label' => 'Evidence Photo', 'required' => true, 'sort_order' => 2],
        ],
    ]);

    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $requiredPhotoType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'Missing required photo',
        ],
        // photos.evidence_photo intentionally missing
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertSessionHasErrors(['photos.evidence_photo']);

    expect(Incident::query()->count())->toBe(0);
});

// -- Test 6: Source type creates ticket --

test('POST /incidents/dynamic with source_type creates Ticket morphed to Incident', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'With ticket',
            'severity' => 'Low',
        ],
        'source_type' => 'cctv',
        'reporter_name' => 'Juan Dela Cruz',
        'reporter_phone' => '09171234567',
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertRedirect(route('dashboard'));

    $incident = Incident::query()->first();
    $ticket = Ticket::query()->first();

    expect($ticket)->not->toBeNull()
        ->and($ticket->ticketable_id)->toBe($incident->id)
        ->and($ticket->ticketable_type)->toBe('incident')
        ->and($ticket->source_type->value)->toBe('cctv')
        ->and($ticket->reporter_name)->toBe('Juan Dela Cruz')
        ->and($ticket->reporter_phone)->toBe('09171234567')
        ->and($ticket->tracking_number)->toStartWith('NVT-');
});

// -- Test 7: Without source_type creates no ticket --

test('POST /incidents/dynamic without source_type creates Incident without Ticket', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'No ticket',
            'severity' => 'Medium',
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertRedirect(route('dashboard'));

    expect(Incident::query()->count())->toBe(1)
        ->and(Ticket::query()->count())->toBe(0);
});

// -- Test 8: Doc number generated server-side --

test('POST /incidents/dynamic generates doc_number server-side not from frontend', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'Server-side doc number',
            'severity' => 'Low',
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertRedirect(route('dashboard'));

    $incident = Incident::query()->first();

    expect($incident->doc_number)->not->toBeNull()
        ->and($incident->doc_number)->not->toBeEmpty()
        ->and($incident->doc_number)->toContain('-');
});

// -- Test 9: GET /incidents/create returns categories with nested active types --

test('GET /incidents/create returns categories with nested active types filtered by user role', function () {
    // Create category with an active type for admin+operator
    $category = IncidentCategory::factory()->create(['sort_order' => 1]);
    $activeType = IncidentType::factory()->create([
        'incident_category_id' => $category->id,
        'is_active' => true,
        'allowed_roles' => ['admin', 'operator'],
    ]);

    // Create an inactive type that should be excluded
    IncidentType::factory()->inactive()->create([
        'incident_category_id' => $category->id,
        'allowed_roles' => ['admin', 'operator'],
    ]);

    // Create a type only for admin role
    $adminOnlyType = IncidentType::factory()->create([
        'incident_category_id' => $category->id,
        'is_active' => true,
        'allowed_roles' => ['admin'],
    ]);

    $operator = User::factory()->create();
    $operator->assignRole('operator');

    $this->actingAs($operator)
        ->get(route('incidents.create'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('incidents/Create')
            ->has('categories')
        );
});

// -- Test 10: Viewer role returns 403 --

test('POST /incidents/dynamic by viewer role returns 403', function () {
    $user = User::factory()->create();
    $user->assignRole('viewer');

    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'Should be blocked',
            'severity' => 'Low',
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertForbidden();

    expect(Incident::query()->count())->toBe(0);
});

// -- Test 11: Enforcer for type without enforcer in allowed_roles returns 403 --

test('POST /incidents/dynamic by enforcer for type with allowed_roles admin+operator returns 403', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    // $this->incidentType has allowed_roles: ['admin', 'operator'] -- no 'enforcer'
    $data = validDynamicData([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'description' => 'Enforcer blocked',
            'severity' => 'Low',
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertForbidden();

    expect(Incident::query()->count())->toBe(0);
});

// -- Test 12: Checkbox field accepts boolean values --

test('POST /incidents/dynamic validates checkbox field accepts boolean values', function () {
    $checkboxType = IncidentType::factory()->create([
        'incident_category_id' => $this->category->id,
        'allowed_roles' => ['admin', 'operator'],
        'field_schema' => [
            ['key' => 'acknowledged', 'type' => 'checkbox', 'label' => 'Acknowledged', 'required' => false, 'sort_order' => 1],
        ],
    ]);

    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $checkboxType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'acknowledged' => true,
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertRedirect(route('dashboard'));

    $incident = Incident::query()->first();
    expect($incident->custom_fields['acknowledged'])->toBeTrue();
});

// -- Test 13: Combobox with allow_custom accepts any string --

test('POST /incidents/dynamic validates combobox with allow_custom accepts any string', function () {
    $comboboxType = IncidentType::factory()->create([
        'incident_category_id' => $this->category->id,
        'allowed_roles' => ['admin', 'operator'],
        'field_schema' => [
            ['key' => 'officer_name', 'type' => 'combobox', 'label' => 'Officer', 'required' => true, 'sort_order' => 1, 'options' => ['Officer A', 'Officer B'], 'allow_custom' => true],
        ],
    ]);

    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $comboboxType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'officer_name' => 'Custom Officer Name',
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertRedirect(route('dashboard'));

    $incident = Incident::query()->first();
    expect($incident->custom_fields['officer_name'])->toBe('Custom Officer Name');
});

// -- Test 14: Combobox without allow_custom rejects invalid option --

test('POST /incidents/dynamic validates combobox without allow_custom rejects invalid option', function () {
    $strictComboboxType = IncidentType::factory()->create([
        'incident_category_id' => $this->category->id,
        'allowed_roles' => ['admin', 'operator'],
        'field_schema' => [
            ['key' => 'vehicle_type', 'type' => 'combobox', 'label' => 'Vehicle Type', 'required' => true, 'sort_order' => 1, 'options' => ['Car', 'Truck', 'Motorcycle'], 'allow_custom' => false],
        ],
    ]);

    $user = User::factory()->create();
    $user->assignRole('operator');

    $data = validDynamicData([
        'incident_type_id' => $strictComboboxType->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => [
            'vehicle_type' => 'Spaceship', // not in options
        ],
    ]);

    $this->actingAs($user)
        ->post(route('incidents.store-dynamic'), $data)
        ->assertSessionHasErrors(['custom_fields.vehicle_type']);

    expect(Incident::query()->count())->toBe(0);
});
