<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('shares flash success message via inertia', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)
        ->withSession(['success' => 'Record created successfully'])
        ->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('flash')
        ->where('flash.success', 'Record created successfully')
    );
});

test('shares flash error message via inertia', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)
        ->withSession(['error' => 'Something went wrong'])
        ->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('flash')
        ->where('flash.error', 'Something went wrong')
    );
});

test('shares flash warning message via inertia', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)
        ->withSession(['warning' => 'Please review your input'])
        ->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('flash')
        ->where('flash.warning', 'Please review your input')
    );
});

test('flash props are null when no flash messages exist', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertInertia(fn ($page) => $page
        ->has('flash')
        ->where('flash.success', null)
        ->where('flash.error', null)
        ->where('flash.warning', null)
    );
});
