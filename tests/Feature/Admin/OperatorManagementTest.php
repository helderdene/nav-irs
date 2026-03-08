<?php

use App\Models\Operator;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

it('rejects non-admin from accessing admin operators', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('admin.operators.index'))
        ->assertForbidden();
});

it('allows admin to list operators', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Operator::factory()->count(3)->create();

    $this->actingAs($admin)
        ->get(route('admin.operators.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/operators/Index')
            ->has('operators.data', 3)
            ->has('shifts')
            ->has('teams')
        );
});

it('allows admin to create operator', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.operators.store'), [
            'name' => 'New Operator',
            'badge_number' => 'CCTV-9999',
            'team' => 'Alpha',
            'shift' => 'morning',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Operator::where('badge_number', 'CCTV-9999')->exists())->toBeTrue();
});

it('allows admin to update operator', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $operator = Operator::factory()->create(['name' => 'Original']);

    $this->actingAs($admin)
        ->put(route('admin.operators.update', $operator), [
            'name' => 'Updated',
            'badge_number' => $operator->badge_number,
            'team' => $operator->team,
            'shift' => $operator->shift->value,
            'is_active' => false,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($operator->fresh()->name)->toBe('Updated');
    expect($operator->fresh()->is_active)->toBeFalse();
});

it('allows admin to delete operator', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $operator = Operator::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.operators.destroy', $operator))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertSoftDeleted('operators', ['id' => $operator->id]);
});

it('rejects duplicate badge number on create', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Operator::factory()->create(['badge_number' => 'CCTV-0001']);

    $this->actingAs($admin)
        ->post(route('admin.operators.store'), [
            'name' => 'Another',
            'badge_number' => 'CCTV-0001',
            'team' => 'Alpha',
            'shift' => 'morning',
        ])
        ->assertSessionHasErrors('badge_number');
});
