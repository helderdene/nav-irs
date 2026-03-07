<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('authenticated user can access all monitoring module placeholder pages', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $routes = [
        '/cctv-requests',
        '/violations',
        '/accidents',
        '/apprehensions',
        '/waste-disposals',
        '/electrical-incidents',
        '/reports',
    ];

    foreach ($routes as $route) {
        $this->actingAs($user)->get($route)->assertSuccessful();
    }
});

test('placeholder pages render ComingSoon component with module name', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get('/cctv-requests');

    $response->assertInertia(fn ($page) => $page
        ->component('modules/ComingSoon')
        ->where('moduleName', 'CCTV Footage Requests')
    );
});

test('admin placeholder pages render ComingSoon component', function () {
    Role::findOrCreate('admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $response = $this->actingAs($user)->get('/admin/users');

    $response->assertInertia(fn ($page) => $page
        ->component('modules/ComingSoon')
        ->where('moduleName', 'User Management')
    );
});

test('unauthenticated user cannot access module pages', function () {
    $this->get('/cctv-requests')->assertRedirect('/login');
    $this->get('/violations')->assertRedirect('/login');
});
