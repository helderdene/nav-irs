<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('authenticated user can access all monitoring module placeholder pages', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $routes = [
        '/accidents',
        '/apprehensions',
    ];

    foreach ($routes as $route) {
        $this->actingAs($user)->get($route)->assertSuccessful();
    }
});

test('admin pages render correct Inertia components', function () {
    Role::findOrCreate('admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $response = $this->actingAs($user)->get('/admin/users');

    $response->assertInertia(fn ($page) => $page
        ->component('admin/users/Index')
    );
});

test('unauthenticated user cannot access module pages', function () {
    $this->get('/cctv-requests')->assertRedirect('/login');
    $this->get('/violations')->assertRedirect('/login');
});
