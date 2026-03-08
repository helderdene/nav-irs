<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

it('allows active user to access dashboard', function () {
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

it('redirects deactivated user to login', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

it('invalidates session for deactivated user', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->assignRole('operator');

    $response = $this->actingAs($user)
        ->get(route('dashboard'));

    $response->assertRedirect(route('login'));

    $this->assertGuest();
});

it('passes through for unauthenticated request', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});
