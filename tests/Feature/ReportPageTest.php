<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('admin can access reports page', function () {
    Role::findOrCreate('admin', 'web');

    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user)->get('/reports')->assertSuccessful();
});

test('operator can access reports page', function () {
    Role::findOrCreate('operator', 'web');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)->get('/reports')->assertSuccessful();
});

test('enforcer cannot access reports page', function () {
    Role::findOrCreate('enforcer', 'web');

    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $this->actingAs($user)->get('/reports')->assertForbidden();
});

test('unauthenticated user is redirected from reports page', function () {
    $this->get('/reports')->assertRedirect('/login');
});
