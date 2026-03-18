<?php

use App\Models\IncidentType;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');
});

test('admin can access reports page', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user)->get('/reports')->assertSuccessful();
});

test('operator can access reports page', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)->get('/reports')->assertSuccessful();
});

test('enforcer cannot access reports page', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $this->actingAs($user)->get('/reports')->assertForbidden();
});

test('unauthenticated user is redirected from reports page', function () {
    $this->get('/reports')->assertRedirect('/login');
});

test('reports page includes incidentTypes prop with active types', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    IncidentType::factory()->count(3)->create();
    IncidentType::factory()->inactive()->create();

    $response = $this->actingAs($user)->get('/reports');

    $response->assertInertia(fn ($page) => $page
        ->component('modules/reports/Index')
        ->has('incidentTypes', 3)
        ->has('barangays')
    );
});
