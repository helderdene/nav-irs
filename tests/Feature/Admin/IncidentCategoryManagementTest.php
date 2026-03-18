<?php

use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');
});

it('rejects non-admin from accessing admin incident types page', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('admin.incident-types.index'))
        ->assertForbidden();
});

it('allows admin to view incident types index with categories and roles', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();
    IncidentType::factory()->count(2)->create(['incident_category_id' => $category->id]);

    $this->actingAs($admin)
        ->get(route('admin.incident-types.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/incident-types/Index')
            ->has('categories', 1)
            ->has('categories.0.incident_types', 2)
            ->has('roles', 4)
        );
});

it('allows admin to create a category with auto sort_order', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    IncidentCategory::factory()->create(['sort_order' => 5]);

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Public Safety',
            'icon' => 'Shield',
            'color' => 'blue',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $category = IncidentCategory::where('name', 'Public Safety')->first();
    expect($category)->not->toBeNull();
    expect($category->sort_order)->toBe(6);
});

it('rejects creating category with missing name', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'icon' => 'Shield',
            'color' => 'blue',
        ])
        ->assertSessionHasErrors('name');
});

it('rejects creating category with duplicate name', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    IncidentCategory::factory()->create(['name' => 'Existing Category']);

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Existing Category',
            'icon' => 'Shield',
            'color' => 'blue',
        ])
        ->assertSessionHasErrors('name');
});

it('allows admin to update a category', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create(['name' => 'Old Name']);

    $this->actingAs($admin)
        ->put(route('admin.categories.update', $category), [
            'name' => 'New Name',
            'icon' => 'Leaf',
            'color' => 'green',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($category->fresh()->name)->toBe('New Name');
    expect($category->fresh()->icon)->toBe('Leaf');
    expect($category->fresh()->color)->toBe('green');
});

it('allows admin to delete a category with no types', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertSoftDeleted('incident_categories', ['id' => $category->id]);
});

it('blocks deleting a category that has types', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();
    IncidentType::factory()->create(['incident_category_id' => $category->id]);

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(IncidentCategory::find($category->id))->not->toBeNull();
});

it('allows admin to reorder categories', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $catA = IncidentCategory::factory()->create(['sort_order' => 0]);
    $catB = IncidentCategory::factory()->create(['sort_order' => 1]);
    $catC = IncidentCategory::factory()->create(['sort_order' => 2]);

    $this->actingAs($admin)
        ->patch(route('admin.categories.reorder'), [
            'ids' => [$catC->id, $catA->id, $catB->id],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($catC->fresh()->sort_order)->toBe(0);
    expect($catA->fresh()->sort_order)->toBe(1);
    expect($catB->fresh()->sort_order)->toBe(2);
});
