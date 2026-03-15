<?php

use App\Models\Department;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

it('rejects non-admin from accessing admin departments', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('admin.departments.index'))
        ->assertForbidden();
});

it('allows admin to list departments', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Department::factory()->count(3)->create();

    $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/departments/Index')
            ->has('departments.data', 3)
        );
});

it('allows admin to create department', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Philippine National Police - Navotas',
            'abbreviation' => 'PNP',
            'phone' => '09171234567',
            'head_name' => 'Juan Dela Cruz',
            'description' => 'Handles law enforcement operations.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Department::where('name', 'Philippine National Police - Navotas')->exists())->toBeTrue();
});

it('allows admin to update department', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $department = Department::factory()->create(['name' => 'Old Name', 'abbreviation' => 'OLD']);

    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => 'New Name',
            'abbreviation' => 'NEW',
            'phone' => '09181234567',
            'head_name' => 'New Head',
            'description' => 'Updated description.',
            'is_active' => false,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($department->fresh()->name)->toBe('New Name');
    expect($department->fresh()->is_active)->toBeFalse();
});

it('allows admin to deactivate department via update', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $department = Department::factory()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => $department->name,
            'abbreviation' => $department->abbreviation,
            'is_active' => false,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($department->fresh()->is_active)->toBeFalse();
});

it('rejects duplicate department name on create', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Department::factory()->create(['name' => 'Existing Department']);

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Existing Department',
            'abbreviation' => 'EXD',
        ])
        ->assertSessionHasErrors('name');
});

it('rejects duplicate abbreviation on create', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Department::factory()->create(['abbreviation' => 'DUP']);

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Some New Department',
            'abbreviation' => 'DUP',
        ])
        ->assertSessionHasErrors('abbreviation');
});
