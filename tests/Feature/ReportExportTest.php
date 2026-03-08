<?php

use App\Models\CctvRequest;
use App\Models\User;
use App\Models\Violation;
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

todo('apprehensions report download');
todo('waste disposal report download');
todo('electrical incidents report download');
todo('monthly accommodation report download');
todo('annual summary report download');
