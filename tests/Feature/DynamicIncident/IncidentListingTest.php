<?php

use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\User;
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
        'slug' => 'test-type',
        'allowed_roles' => ['admin', 'operator', 'viewer'],
        'field_schema' => [
            ['key' => 'description', 'type' => 'textarea', 'label' => 'Description', 'required' => true, 'sort_order' => 1],
            ['key' => 'severity', 'type' => 'select', 'label' => 'Severity', 'required' => true, 'sort_order' => 2, 'options' => ['Low', 'Medium', 'High']],
            ['key' => 'vehicle_type', 'type' => 'text', 'label' => 'Vehicle Type', 'required' => false, 'sort_order' => 3],
            ['key' => 'notes_extra', 'type' => 'text', 'label' => 'Extra Notes', 'required' => false, 'sort_order' => 4],
            ['key' => 'scene_photo', 'type' => 'photo', 'label' => 'Scene Photo', 'required' => false, 'sort_order' => 5],
        ],
    ]);

    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

// -- Test 1: Index returns 200 with correct Inertia page and props --

test('GET /incidents/{slug} returns 200 with Inertia page and correct props', function () {
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'barangay_id' => $this->barangay->id,
        'operator_id' => $this->operator->id,
        'custom_fields' => ['description' => 'Test incident', 'severity' => 'High'],
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('incidents/TypeIndex')
            ->has('incidents')
            ->has('incidentType')
            ->has('displayFields')
            ->has('filters')
            ->has('barangays')
            ->has('operators')
        );
});

// -- Test 2: displayFields contains first 3-4 non-photo fields --

test('displayFields contains first 3-4 non-photo custom fields sorted by sort_order', function () {
    $this->actingAs($this->user)
        ->get('/incidents/test-type')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('displayFields', 4)
            ->where('displayFields.0.key', 'description')
            ->where('displayFields.1.key', 'severity')
            ->where('displayFields.2.key', 'vehicle_type')
            ->where('displayFields.3.key', 'notes_extra')
        );
});

// -- Test 3: date_from filter --

test('date_from filter returns only incidents on or after the date', function () {
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => '2026-03-10',
        'doc_number' => 'OLD-001',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => '2026-03-15',
        'doc_number' => 'NEW-001',
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?date_from=2026-03-14')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidents.data', 1)
            ->where('incidents.data.0.doc_number', 'NEW-001')
        );
});

// -- Test 4: date_to filter --

test('date_to filter returns only incidents on or before the date', function () {
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => '2026-03-10',
        'doc_number' => 'OLD-001',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => '2026-03-15',
        'doc_number' => 'NEW-001',
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?date_to=2026-03-12')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidents.data', 1)
            ->where('incidents.data.0.doc_number', 'OLD-001')
        );
});

// -- Test 5: barangay_id filter --

test('barangay_id filter returns only incidents matching that barangay', function () {
    $otherBarangay = Barangay::factory()->create();

    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'barangay_id' => $this->barangay->id,
        'doc_number' => 'MATCH-001',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'barangay_id' => $otherBarangay->id,
        'doc_number' => 'OTHER-001',
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?barangay_id='.$this->barangay->id)
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidents.data', 1)
            ->where('incidents.data.0.doc_number', 'MATCH-001')
        );
});

// -- Test 6: operator_id filter --

test('operator_id filter returns only incidents matching that operator', function () {
    $otherOperator = Operator::factory()->create();

    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $this->operator->id,
        'doc_number' => 'MATCH-001',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'operator_id' => $otherOperator->id,
        'doc_number' => 'OTHER-001',
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?operator_id='.$this->operator->id)
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidents.data', 1)
            ->where('incidents.data.0.doc_number', 'MATCH-001')
        );
});

// -- Test 7: search matches doc_number --

test('search filter matches doc_number substring', function () {
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'doc_number' => 'ABC-123',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'doc_number' => 'XYZ-999',
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?search=ABC')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidents.data', 1)
            ->where('incidents.data.0.doc_number', 'ABC-123')
        );
});

// -- Test 8: search matches custom_fields JSON content --

test('search filter matches custom_fields JSON content', function () {
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'doc_number' => 'INC-001',
        'custom_fields' => ['description' => 'Suspicious vehicle near school'],
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'doc_number' => 'INC-002',
        'custom_fields' => ['description' => 'Normal patrol'],
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?search=Suspicious')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidents.data', 1)
            ->where('incidents.data.0.doc_number', 'INC-001')
        );
});

// -- Test 9: sort by doc_number asc --

test('sort=doc_number&direction=asc returns incidents sorted ascending by doc_number', function () {
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'doc_number' => 'ZZZ-001',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'doc_number' => 'AAA-001',
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?sort=doc_number&direction=asc')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('incidents.data.0.doc_number', 'AAA-001')
            ->where('incidents.data.1.doc_number', 'ZZZ-001')
        );
});

// -- Test 10: sort by date desc --

test('sort=date&direction=desc returns incidents sorted descending by date', function () {
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => '2026-03-10',
        'doc_number' => 'OLD-001',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => '2026-03-15',
        'doc_number' => 'NEW-001',
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?sort=date&direction=desc')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('incidents.data.0.doc_number', 'NEW-001')
            ->where('incidents.data.1.doc_number', 'OLD-001')
        );
});

// -- Test 11: per_page=10 returns 10 items per page --

test('per_page=10 returns 10 items per page', function () {
    Incident::factory()->count(15)->create([
        'incident_type_id' => $this->incidentType->id,
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type?per_page=10')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('incidents.data', 10)
            ->where('incidents.per_page', 10)
        );
});

// -- Test 12: Unauthorized role gets 403 --

test('user whose role is not in incidentType allowed_roles gets 403', function () {
    $enforcer = User::factory()->create();
    $enforcer->assignRole('enforcer');

    // incidentType has allowed_roles: ['admin', 'operator', 'viewer'] -- no 'enforcer'
    $this->actingAs($enforcer)
        ->get('/incidents/test-type')
        ->assertForbidden();
});

// -- Test 13: admin can delete (soft-delete) --

test('DELETE /incidents/{incident} soft-deletes and redirects back with success flash', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
    ]);

    $this->actingAs($this->user)
        ->delete('/incidents/'.$incident->id)
        ->assertRedirect()
        ->assertSessionHas('success', 'Incident deleted.');

    expect($incident->fresh()->trashed())->toBeTrue();
});

// -- Test 14: non-admin cannot delete (403) --

test('non-admin user cannot delete incident', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
    ]);

    $this->actingAs($viewer)
        ->delete('/incidents/'.$incident->id)
        ->assertForbidden();

    expect($incident->fresh()->trashed())->toBeFalse();
});

// -- Test 15: show returns single incident with photo_urls --

test('GET /incidents/{slug}/{incident} returns single incident with photo_urls', function () {
    $incident = Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'custom_fields' => ['description' => 'Full detail', 'severity' => 'High'],
    ]);

    $this->actingAs($this->user)
        ->get('/incidents/test-type/'.$incident->id)
        ->assertSuccessful()
        ->assertJsonStructure([
            'id',
            'doc_number',
            'date',
            'custom_fields',
            'photo_urls',
        ]);
});
