<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('unauthenticated requests are redirected to login', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});

test('authenticated requests receive sidebarCategories and incidentCounts shared props', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('sidebarCategories')
        ->has('incidentCounts')
    );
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
