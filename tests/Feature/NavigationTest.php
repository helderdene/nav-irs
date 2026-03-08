<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('shares module counts for authenticated users', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('moduleCounts')
        ->has('moduleCounts.cctvRequests')
        ->has('moduleCounts.violationsWithOvr')
        ->has('moduleCounts.violationsWithoutOvr')
        ->has('moduleCounts.accidents')
        ->has('moduleCounts.apprehensions')
        ->has('moduleCounts.wasteDisposals')
        ->has('moduleCounts.electricalIncidents')
    );
});

test('does not share module counts for unauthenticated requests', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});

test('admin can access admin routes', function () {
    Role::findOrCreate('admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user)->get('/admin/users')->assertSuccessful();
    $this->actingAs($user)->get('/admin/operators')->assertSuccessful();
    $this->actingAs($user)->get('/admin/barangays')->assertSuccessful();
    $this->actingAs($user)->get('/admin/audit-log')->assertSuccessful();
});

test('operator cannot access admin routes', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
    $this->actingAs($user)->get('/admin/operators')->assertForbidden();
    $this->actingAs($user)->get('/admin/barangays')->assertForbidden();
    $this->actingAs($user)->get('/admin/audit-log')->assertForbidden();
});

test('enforcer cannot access admin routes', function () {
    Role::findOrCreate('enforcer', 'web');

    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
});

test('viewer cannot access admin routes', function () {
    Role::findOrCreate('viewer', 'web');

    $user = User::factory()->create();
    $user->assignRole('viewer');

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
    $this->actingAs($user)->get('/admin/operators')->assertForbidden();
    $this->actingAs($user)->get('/admin/barangays')->assertForbidden();
    $this->actingAs($user)->get('/admin/audit-log')->assertForbidden();
});

test('viewer can access module index pages', function () {
    Role::findOrCreate('viewer', 'web');

    $user = User::factory()->create();
    $user->assignRole('viewer');

    $this->actingAs($user)->get('/dashboard')->assertSuccessful();
    $this->actingAs($user)->get('/cctv-requests')->assertSuccessful();
    $this->actingAs($user)->get('/violations')->assertSuccessful();
    $this->actingAs($user)->get('/accidents')->assertSuccessful();
    $this->actingAs($user)->get('/apprehensions')->assertSuccessful();
    $this->actingAs($user)->get('/waste-disposals')->assertSuccessful();
    $this->actingAs($user)->get('/electrical-incidents')->assertSuccessful();
});
