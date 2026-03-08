<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');
});

it('rejects non-admin from accessing admin users', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

it('allows admin to view users list', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    User::factory()->count(3)->create()->each(fn ($u) => $u->assignRole('operator'));

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/users/Index')
            ->has('users.data', 4)
            ->has('roles', 4)
            ->has('operators')
        );
});

it('allows admin to create a user with role', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'New User',
            'username' => 'newuser',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'operator',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $newUser = User::where('username', 'newuser')->first();
    expect($newUser)->not->toBeNull();
    expect($newUser->hasRole('operator'))->toBeTrue();
});

it('allows admin to create a user with viewer role', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'LGU Viewer',
            'username' => 'lguviewer',
            'email' => 'lguviewer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'viewer',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $newUser = User::where('username', 'lguviewer')->first();
    expect($newUser)->not->toBeNull();
    expect($newUser->hasRole('viewer'))->toBeTrue();
});

it('allows admin to update user', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $user = User::factory()->create(['name' => 'Original Name']);
    $user->assignRole('operator');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Updated Name',
            'username' => $user->username,
            'email' => $user->email,
            'role' => 'enforcer',
            'is_active' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($user->fresh()->name)->toBe('Updated Name');
    expect($user->fresh()->hasRole('enforcer'))->toBeTrue();
});

it('allows admin to update user password', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'role' => 'operator',
            'is_active' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});

it('allows admin to deactivate user', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('operator');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => 'operator',
            'is_active' => false,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($user->fresh()->is_active)->toBeFalse();
});

it('prevents admin from deactivating themselves', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => false,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($admin->fresh()->is_active)->toBeTrue();
});

it('allows admin to delete user', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $user))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertSoftDeleted('users', ['id' => $user->id]);
});

it('prevents admin from deleting themselves', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(User::find($admin->id))->not->toBeNull();
});

it('rejects duplicate username on create', function () {
    $admin = User::factory()->create(['username' => 'taken']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'New User',
            'username' => 'taken',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'operator',
        ])
        ->assertSessionHasErrors('username');
});

it('rejects duplicate email on create', function () {
    $admin = User::factory()->create(['email' => 'taken@example.com']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'New User',
            'username' => 'newuser',
            'email' => 'taken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'operator',
        ])
        ->assertSessionHasErrors('email');
});
