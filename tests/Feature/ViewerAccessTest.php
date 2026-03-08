<?php

use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\Operator;
use App\Models\User;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');
});

test('viewer can access dashboard (full dashboard, not enforcer)', function () {
    $this->actingAs($this->viewer)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Dashboard'));
});

test('viewer can access all module index pages', function () {
    $routes = [
        '/cctv-requests',
        '/violations',
        '/accidents',
        '/apprehensions',
        '/waste-disposals',
        '/electrical-incidents',
    ];

    foreach ($routes as $route) {
        $this->actingAs($this->viewer)
            ->get($route)
            ->assertOk();
    }
});

test('viewer can access reports page', function () {
    $this->actingAs($this->viewer)
        ->get('/reports')
        ->assertOk();
});

test('viewer can access module export routes', function () {
    $barangay = Barangay::factory()->create();
    $operator = Operator::factory()->create();

    CctvRequest::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $this->viewer->id,
    ]);

    Violation::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'has_ovr' => true,
    ]);

    Violation::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'has_ovr' => false,
    ]);

    Accident::factory()->create(['barangay_id' => $barangay->id, 'operator_id' => $operator->id]);
    Apprehension::factory()->create(['barangay_id' => $barangay->id, 'operator_id' => $operator->id]);
    WasteDisposal::factory()->create(['barangay_id' => $barangay->id, 'operator_id' => $operator->id]);
    ElectricalIncident::factory()->create(['barangay_id' => $barangay->id, 'operator_id' => $operator->id]);

    $exportRoutes = [
        '/cctv-requests/export',
        '/violations/export/with-ovr',
        '/violations/export/no-ovr',
        '/accidents/export',
        '/apprehensions/export',
        '/waste-disposals/export',
        '/electrical-incidents/export',
    ];

    foreach ($exportRoutes as $route) {
        $this->actingAs($this->viewer)
            ->get($route)
            ->assertSuccessful();
    }
});

test('viewer can access report export routes', function () {
    $this->actingAs($this->viewer)
        ->get('/reports/cctv-requests?date_from=2026-01-01&date_to=2026-12-31&format=xlsx')
        ->assertSuccessful();

    $this->actingAs($this->viewer)
        ->get('/reports/violations?date_from=2026-01-01&date_to=2026-12-31&format=xlsx')
        ->assertSuccessful();
});

test('viewer cannot access incident create page', function () {
    $this->actingAs($this->viewer)
        ->get('/incidents/create')
        ->assertForbidden();
});

test('viewer cannot store incident', function () {
    $barangay = Barangay::factory()->create();
    $operator = Operator::factory()->create();

    $this->actingAs($this->viewer)
        ->post('/incidents', [
            'incident_type' => 'request',
            'doc_number' => '030826-0001',
            'date' => '2026-03-08',
            'time' => '1430H',
            'location' => 'Main Street',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'case_type' => 'Theft',
        ])
        ->assertForbidden();
});

test('viewer cannot update records', function () {
    $barangay = Barangay::factory()->create();
    $operator = Operator::factory()->create();

    $cctvRequest = CctvRequest::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $this->viewer->id,
        'status' => \App\Enums\CctvRequestStatus::Open,
    ]);

    $violation = Violation::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
    ]);

    $accident = Accident::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
    ]);

    $apprehension = Apprehension::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
    ]);

    $wasteDisposal = WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
    ]);

    $electricalIncident = ElectricalIncident::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
    ]);

    $this->actingAs($this->viewer)
        ->put(route('cctv-requests.update', $cctvRequest), [
            'request_date' => $cctvRequest->request_date->toDateString(),
            'case_type' => $cctvRequest->case_type,
            'requesting_party' => $cctvRequest->requesting_party,
            'barangay_id' => $barangay->id,
        ])
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-01-15',
            'violation_type' => 'No Helmet',
            'barangay_id' => $barangay->id,
        ])
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->put(route('accidents.update', $accident), [
            'accident_date' => '2026-01-15',
            'party_type' => $accident->party_type->value,
            'barangay_id' => $barangay->id,
        ])
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->put(route('apprehensions.update', $apprehension), [
            'apprehension_date' => '2026-01-15',
            'violation_type' => 'No Helmet',
            'barangay_id' => $barangay->id,
        ])
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->put(route('waste-disposals.update', $wasteDisposal), [
            'incident_date' => '2026-01-15',
            'barangay_id' => $barangay->id,
        ])
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->put(route('electrical-incidents.update', $electricalIncident), [
            'incident_date' => '2026-01-15',
            'barangay_id' => $barangay->id,
        ])
        ->assertForbidden();
});

test('viewer cannot delete records', function () {
    $barangay = Barangay::factory()->create();
    $operator = Operator::factory()->create();

    $cctvRequest = CctvRequest::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $this->viewer->id,
    ]);

    $violation = Violation::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
    ]);

    $this->actingAs($this->viewer)
        ->delete(route('cctv-requests.destroy', $cctvRequest))
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->delete(route('violations.destroy', $violation))
        ->assertForbidden();
});

test('viewer cannot access admin pages', function () {
    $adminRoutes = [
        '/admin/users',
        '/admin/operators',
        '/admin/barangays',
        '/admin/audit-log',
    ];

    foreach ($adminRoutes as $route) {
        $this->actingAs($this->viewer)
            ->get($route)
            ->assertForbidden();
    }
});
