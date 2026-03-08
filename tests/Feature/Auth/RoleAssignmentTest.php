<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Role;

test('admin user is created with admin role after seeding', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(AdminUserSeeder::class);

    $admin = User::where('username', 'admin')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->hasRole('admin'))->toBeTrue();
});

test('admin can assign role to another user', function () {
    $this->seed(RoleSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $user = User::factory()->create();
    $user->assignRole('operator');

    expect($user->hasRole('operator'))->toBeTrue();
});

test('user can have role removed', function () {
    $this->seed(RoleSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('operator');

    expect($user->hasRole('operator'))->toBeTrue();

    $user->removeRole('operator');

    expect($user->fresh()->hasRole('operator'))->toBeFalse();
});

test('four roles exist after seeding', function () {
    $this->seed(RoleSeeder::class);

    $roles = Role::pluck('name')->sort()->values()->all();

    expect(Role::count())->toBe(4)
        ->and($roles)->toBe(['admin', 'enforcer', 'operator', 'viewer']);
});
