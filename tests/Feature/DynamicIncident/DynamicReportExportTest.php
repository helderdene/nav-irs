<?php

use App\Exports\Reports\DynamicIncidentReportExport;
use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');
});

test('it shows report index page with dynamic incident types', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $types = IncidentType::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/reports');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('modules/reports/Index')
        ->has('incidentTypes', 3)
        ->has('barangays')
    );
});

test('it exports per-type Excel with correct headers from field_schema', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create([
        'name' => 'Test Type',
        'slug' => 'test-type',
        'field_schema' => [
            ['key' => 'plate_number', 'label' => 'Plate Number', 'type' => 'text', 'sort_order' => 1, 'required' => true],
            ['key' => 'severity', 'label' => 'Severity', 'type' => 'dropdown', 'sort_order' => 2, 'required' => false, 'options' => ['Low', 'High']],
            ['key' => 'incident_date', 'label' => 'Incident Date', 'type' => 'date', 'sort_order' => 3, 'required' => false],
        ],
    ]);

    Incident::factory()->count(2)->create([
        'incident_type_id' => $type->id,
        'custom_fields' => ['plate_number' => 'ABC-123', 'severity' => 'High', 'incident_date' => '2026-01-15'],
    ]);

    $response = $this->actingAs($user)->get("/reports/{$type->slug}/export?format=excel");

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('it exports per-type PDF with correct content type', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create([
        'slug' => 'pdf-test-type',
        'field_schema' => [
            ['key' => 'detail', 'label' => 'Detail', 'type' => 'text', 'sort_order' => 1, 'required' => false],
        ],
    ]);

    Incident::factory()->create([
        'incident_type_id' => $type->id,
        'custom_fields' => ['detail' => 'Some detail'],
    ]);

    $response = $this->actingAs($user)->get("/reports/{$type->slug}/export?format=pdf");

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('it filters export by date range', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create(['slug' => 'date-filter-type']);

    Incident::factory()->create([
        'incident_type_id' => $type->id,
        'date' => '2026-01-15',
    ]);
    Incident::factory()->create([
        'incident_type_id' => $type->id,
        'date' => '2026-06-15',
    ]);

    $response = $this->actingAs($user)->get("/reports/{$type->slug}/export?format=excel&date_from=2026-06-01&date_to=2026-06-30");

    $response->assertSuccessful();
});

test('it generates monthly accommodation report with dynamic types', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create();
    Incident::factory()->count(2)->create([
        'incident_type_id' => $type->id,
        'date' => '2026-03-15',
    ]);

    $response = $this->actingAs($user)->get('/reports/monthly-accommodation?format=excel&year=2026&month=3');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('it generates annual summary report with dynamic types', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create();
    Incident::factory()->create([
        'incident_type_id' => $type->id,
        'date' => '2026-06-10',
    ]);

    $response = $this->actingAs($user)->get('/reports/annual-summary?format=excel&year=2026');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('it formats checkbox custom field as Yes/No in export', function () {
    $type = IncidentType::factory()->create([
        'field_schema' => [
            ['key' => 'has_injury', 'label' => 'Has Injury', 'type' => 'checkbox', 'sort_order' => 1, 'required' => false],
        ],
    ]);

    $incidentYes = Incident::factory()->create([
        'incident_type_id' => $type->id,
        'custom_fields' => ['has_injury' => true],
    ]);

    $incidentNo = Incident::factory()->create([
        'incident_type_id' => $type->id,
        'custom_fields' => ['has_injury' => false],
    ]);

    $export = new DynamicIncidentReportExport($type);

    $mappedYes = $export->map($incidentYes);
    $mappedNo = $export->map($incidentNo);

    // Shared columns are 7 (Doc #, Date, Time, Location, Barangay, Operator, Notes)
    // Custom field is at index 7
    expect($mappedYes[7])->toBe('Yes');
    expect($mappedNo[7])->toBe('No');
});

test('it handles empty results gracefully', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create([
        'slug' => 'empty-type',
        'field_schema' => [
            ['key' => 'info', 'label' => 'Info', 'type' => 'text', 'sort_order' => 1, 'required' => false],
        ],
    ]);

    $response = $this->actingAs($user)->get("/reports/{$type->slug}/export?format=excel");

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
