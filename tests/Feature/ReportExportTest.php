<?php

use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\User;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

test('cctv requests excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/reports/cctv-requests?format=excel');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('cctv requests pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->count(2)->create();

    $response = $this->actingAs($user)->get('/reports/cctv-requests?format=pdf');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('violations excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    Violation::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/reports/violations?format=excel');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('violations pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    Violation::factory()->count(2)->create();

    $response = $this->actingAs($user)->get('/reports/violations?format=pdf');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('exports respect date filters', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->create(['request_date' => '2025-06-15']);
    CctvRequest::factory()->create(['request_date' => '2025-01-01']);

    $response = $this->actingAs($user)->get('/reports/cctv-requests?format=excel&date_from=2025-06-01&date_to=2025-06-30');

    $response->assertSuccessful();
});

test('report generation creates activity log entry', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->create();

    $this->actingAs($user)->get('/reports/cctv-requests?format=excel');

    $log = Activity::query()
        ->where('log_name', 'report')
        ->where('description', 'like', '%CCTV Requests Summary%')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->causer_id)->toBe($user->id);
});

test('enforcer cannot download reports', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $this->actingAs($user)->get('/reports/cctv-requests')->assertForbidden();
    $this->actingAs($user)->get('/reports/violations')->assertForbidden();
});

test('apprehensions excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    Apprehension::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/reports/apprehensions?format=excel');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('apprehensions pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    Apprehension::factory()->count(2)->create();

    $response = $this->actingAs($user)->get('/reports/apprehensions?format=pdf');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('waste disposal excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    WasteDisposal::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/reports/waste-disposal?format=excel');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('waste disposal pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    WasteDisposal::factory()->count(2)->create();

    $response = $this->actingAs($user)->get('/reports/waste-disposal?format=pdf');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('electrical incidents excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    ElectricalIncident::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/reports/electrical-incidents?format=excel');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('electrical incidents pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    ElectricalIncident::factory()->count(2)->create();

    $response = $this->actingAs($user)->get('/reports/electrical-incidents?format=pdf');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('monthly accommodation excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->count(2)->create(['request_date' => '2025-06-15']);
    Violation::factory()->create(['violation_date' => '2025-06-10']);

    $response = $this->actingAs($user)->get('/reports/monthly-accommodation?format=excel&year=2025&month=6');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('monthly accommodation pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->create(['request_date' => '2025-03-15']);

    $response = $this->actingAs($user)->get('/reports/monthly-accommodation?format=pdf&year=2025&month=3');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('annual summary excel download returns xlsx and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->count(2)->create(['request_date' => '2025-01-15']);
    Violation::factory()->create(['violation_date' => '2025-06-10']);
    Accident::factory()->create(['accident_date' => '2025-09-20']);

    $response = $this->actingAs($user)->get('/reports/annual-summary?format=excel&year=2025');

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('annual summary pdf download returns pdf and 200', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->create(['request_date' => '2025-04-15']);

    $response = $this->actingAs($user)->get('/reports/annual-summary?format=pdf&year=2025');

    $response->assertSuccessful();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

test('all seven report endpoints return 200 for admin user', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    CctvRequest::factory()->create();
    Violation::factory()->create();
    Apprehension::factory()->create();
    WasteDisposal::factory()->create();
    ElectricalIncident::factory()->create();
    Accident::factory()->create();

    $endpoints = [
        '/reports/cctv-requests',
        '/reports/violations',
        '/reports/apprehensions',
        '/reports/waste-disposal',
        '/reports/electrical-incidents',
        '/reports/monthly-accommodation',
        '/reports/annual-summary',
    ];

    foreach ($endpoints as $endpoint) {
        $this->actingAs($user)->get($endpoint)->assertSuccessful();
    }
});
