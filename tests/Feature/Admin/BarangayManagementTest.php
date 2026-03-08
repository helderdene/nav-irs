<?php

use App\Models\Barangay;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

it('rejects non-admin from accessing admin barangays', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('admin.barangays.index'))
        ->assertForbidden();
});

it('allows admin to list barangays', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Barangay::factory()->count(3)->create();

    $this->actingAs($admin)
        ->get(route('admin.barangays.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/barangays/Index')
            ->has('barangays.data', 3)
            ->has('zones')
        );
});

it('allows admin to create barangay', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.barangays.store'), [
            'name' => 'Barangay Uno',
            'captain_name' => 'Juan Dela Cruz',
            'zone' => 'Zone 1',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Barangay::where('name', 'Barangay Uno')->exists())->toBeTrue();
});

it('allows admin to update barangay', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $barangay = Barangay::factory()->create(['name' => 'Old Name']);

    $this->actingAs($admin)
        ->put(route('admin.barangays.update', $barangay), [
            'name' => 'New Name',
            'captain_name' => 'New Captain',
            'zone' => 'Zone 2',
            'is_active' => false,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($barangay->fresh()->name)->toBe('New Name');
    expect($barangay->fresh()->is_active)->toBeFalse();
});

it('allows admin to delete barangay', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $barangay = Barangay::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.barangays.destroy', $barangay))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertSoftDeleted('barangays', ['id' => $barangay->id]);
});

it('rejects duplicate barangay name on create', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Barangay::factory()->create(['name' => 'Existing Barangay']);

    $this->actingAs($admin)
        ->post(route('admin.barangays.store'), [
            'name' => 'Existing Barangay',
        ])
        ->assertSessionHasErrors('name');
});
