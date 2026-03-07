<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

test('user can have a role assigned', function () {
    Role::findOrCreate('admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('admin');

    expect($user->hasRole('admin'))->toBeTrue();
});

test('operator cannot access admin-only routes', function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');

    Route::middleware(['web', 'auth', 'role:admin'])->get('/test-admin-route', fn () => 'admin-only');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get('/test-admin-route');

    $response->assertForbidden();
});

test('admin can access admin-only routes', function () {
    Role::findOrCreate('admin', 'web');

    Route::middleware(['web', 'auth', 'role:admin'])->get('/test-admin-route-ok', fn () => 'admin-only');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $response = $this->actingAs($user)->get('/test-admin-route-ok');

    $response->assertSuccessful();
});

test('unauthenticated user is redirected to login', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('user roles are shared via inertia', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn ($page) => $page
        ->has('auth.roles')
        ->where('auth.roles', fn ($roles) => $roles->contains('operator'))
    );
});
