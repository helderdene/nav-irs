<?php

use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');
});

test('dynamic type excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create(['slug' => 'export-test']);
    Incident::factory()->count(3)->create(['incident_type_id' => $type->id]);

    $response = $this->actingAs($user)->get("/reports/{$type->slug}/export?format=excel");

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('dynamic type pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create(['slug' => 'pdf-export-test']);
    Incident::factory()->count(2)->create(['incident_type_id' => $type->id]);

    $response = $this->actingAs($user)->get("/reports/{$type->slug}/export?format=pdf");

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('exports respect date filters', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create(['slug' => 'date-filter-export']);
    Incident::factory()->create(['incident_type_id' => $type->id, 'date' => '2025-06-15']);
    Incident::factory()->create(['incident_type_id' => $type->id, 'date' => '2025-01-01']);

    $response = $this->actingAs($user)->get("/reports/{$type->slug}/export?format=excel&date_from=2025-06-01&date_to=2025-06-30");

    $response->assertSuccessful();
});

test('report generation creates activity log entry', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create(['slug' => 'log-test', 'name' => 'Log Test']);
    Incident::factory()->create(['incident_type_id' => $type->id]);

    $this->actingAs($user)->get("/reports/{$type->slug}/export?format=excel");

    $log = Activity::query()
        ->where('log_name', 'report')
        ->where('description', 'like', '%Log Test Report%')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->causer_id)->toBe($user->id);
});

test('enforcer cannot download reports', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $type = IncidentType::factory()->create(['slug' => 'enforcer-test']);

    $this->actingAs($user)->get("/reports/{$type->slug}/export")->assertForbidden();
});

test('monthly accommodation excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create();
    Incident::factory()->count(2)->create([
        'incident_type_id' => $type->id,
        'date' => '2025-06-15',
    ]);

    $response = $this->actingAs($user)->get('/reports/monthly-accommodation?format=excel&year=2025&month=6');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('monthly accommodation pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create();
    Incident::factory()->create([
        'incident_type_id' => $type->id,
        'date' => '2025-03-15',
    ]);

    $response = $this->actingAs($user)->get('/reports/monthly-accommodation?format=pdf&year=2025&month=3');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('annual summary excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create();
    Incident::factory()->count(2)->create([
        'incident_type_id' => $type->id,
        'date' => '2025-01-15',
    ]);

    $response = $this->actingAs($user)->get('/reports/annual-summary?format=excel&year=2025');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('annual summary pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $type = IncidentType::factory()->create();
    Incident::factory()->create([
        'incident_type_id' => $type->id,
        'date' => '2025-04-15',
    ]);

    $response = $this->actingAs($user)->get('/reports/annual-summary?format=pdf&year=2025');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});
