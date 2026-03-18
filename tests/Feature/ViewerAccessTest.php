<?php

use App\Models\Barangay;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\User;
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

test('viewer can access reports page', function () {
    $this->actingAs($this->viewer)
        ->get('/reports')
        ->assertOk();
});

test('viewer can access report export routes', function () {
    $type = IncidentType::factory()->create(['slug' => 'vio-ovr']);

    $this->actingAs($this->viewer)
        ->get("/reports/{$type->slug}/export?date_from=2026-01-01&date_to=2026-12-31&format=xlsx")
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
    $type = IncidentType::factory()->create(['slug' => 'vio-ovr']);

    $this->actingAs($this->viewer)
        ->post(route('incidents.store-dynamic'), [
            'incident_type_id' => $type->id,
            'date' => '2026-03-08',
            'time' => '14:30',
            'location' => 'Main Street',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'custom_fields' => ['violation_type' => 'No Helmet'],
        ])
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
