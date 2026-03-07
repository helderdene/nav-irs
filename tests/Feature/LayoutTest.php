<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('renders the sidebar layout for authenticated users', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('auth.user')
        ->has('auth.roles')
        ->where('auth.user.id', $user->id)
    );
});

test('shares user roles in inertia props', function () {
    Role::findOrCreate('admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('auth.roles')
        ->where('auth.roles', fn ($roles) => $roles->contains('admin'))
    );
});

test('shares sidebar open state', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('sidebarOpen')
    );
});

test('redirects unauthenticated users to login', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
});
