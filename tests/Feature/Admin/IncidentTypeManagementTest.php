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

it('rejects non-admin from creating incident types', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $category = IncidentCategory::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.incident-types.store'), [
            'name' => 'Test Type',
            'icon' => 'FileWarning',
            'incident_category_id' => $category->id,
            'allowed_roles' => ['admin', 'operator'],
        ])
        ->assertForbidden();
});

it('allows admin to create an incident type with auto slug and sort_order', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();
    IncidentType::factory()->create([
        'incident_category_id' => $category->id,
        'sort_order' => 3,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.incident-types.store'), [
            'name' => 'Traffic Violation',
            'description' => 'Violation of traffic rules',
            'icon' => 'Car',
            'incident_category_id' => $category->id,
            'allowed_roles' => ['admin', 'operator'],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type = IncidentType::where('name', 'Traffic Violation')->first();
    expect($type)->not->toBeNull();
    expect($type->slug)->toBe('traffic-violation');
    expect($type->sort_order)->toBe(4);
    expect($type->is_active)->toBeTrue();
});

it('rejects creating incident type with invalid allowed_roles', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.incident-types.store'), [
            'name' => 'Test Type',
            'icon' => 'FileWarning',
            'incident_category_id' => $category->id,
            'allowed_roles' => ['admin', 'superuser'],
        ])
        ->assertSessionHasErrors('allowed_roles.1');
});

it('allows admin to update an incident type including category reassignment', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $categoryA = IncidentCategory::factory()->create();
    $categoryB = IncidentCategory::factory()->create();
    $type = IncidentType::factory()->create(['incident_category_id' => $categoryA->id]);

    $this->actingAs($admin)
        ->put(route('admin.incident-types.update', $type), [
            'name' => 'Updated Type Name',
            'icon' => 'AlertTriangle',
            'incident_category_id' => $categoryB->id,
            'allowed_roles' => ['admin', 'enforcer'],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->name)->toBe('Updated Type Name');
    expect($type->incident_category_id)->toBe($categoryB->id);
    expect($type->allowed_roles)->toBe(['admin', 'enforcer']);
});

it('allows admin to toggle incident type active status', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.toggle-active', $type))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($type->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.toggle-active', $type))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($type->fresh()->is_active)->toBeTrue();
});

it('allows admin to clone an incident type', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();
    $original = IncidentType::factory()->create([
        'name' => 'Original Type',
        'description' => 'Original description',
        'icon' => 'Shield',
        'incident_category_id' => $category->id,
        'sort_order' => 1,
        'allowed_roles' => ['admin', 'operator'],
        'field_schema' => [
            ['key' => 'notes', 'type' => 'textarea', 'label' => 'Notes', 'required' => false, 'sort_order' => 1],
        ],
        'doc_number_suffix' => 'OT',
        'doc_number_module' => 'violations',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.incident-types.clone', $original))
        ->assertRedirect()
        ->assertSessionHas('success');

    $clone = IncidentType::where('name', 'Copy of Original Type')->first();
    expect($clone)->not->toBeNull();
    expect($clone->description)->toBe('Original description');
    expect($clone->icon)->toBe('Shield');
    expect($clone->incident_category_id)->toBe($category->id);
    expect($clone->is_active)->toBeTrue();
    expect($clone->allowed_roles)->toBe(['admin', 'operator']);
    expect($clone->field_schema)->toBe([
        ['key' => 'notes', 'type' => 'textarea', 'label' => 'Notes', 'required' => false, 'sort_order' => 1],
    ]);
    expect($clone->doc_number_suffix)->toBeNull();
    expect($clone->doc_number_module)->toBeNull();
    expect($clone->sort_order)->toBe(2);
});

it('handles duplicate slug when cloning an incident type', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();
    $original = IncidentType::factory()->create([
        'name' => 'Test Type',
        'slug' => 'test-type',
        'incident_category_id' => $category->id,
    ]);

    // Create first clone -- slug should be "copy-of-test-type"
    $this->actingAs($admin)
        ->post(route('admin.incident-types.clone', $original))
        ->assertRedirect()
        ->assertSessionHas('success');

    $firstClone = IncidentType::where('name', 'Copy of Test Type')->first();
    expect($firstClone->slug)->toBe('copy-of-test-type');

    // Clone again -- slug should have a uniqueness suffix
    $this->actingAs($admin)
        ->post(route('admin.incident-types.clone', $original))
        ->assertRedirect()
        ->assertSessionHas('success');

    $clones = IncidentType::where('name', 'Copy of Test Type')->get();
    expect($clones)->toHaveCount(2);

    $slugs = $clones->pluck('slug')->toArray();
    expect($slugs)->toContain('copy-of-test-type');
    expect($slugs)->toContain('copy-of-test-type-2');
});

it('allows admin to reorder incident types', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();
    $typeA = IncidentType::factory()->create(['incident_category_id' => $category->id, 'sort_order' => 0]);
    $typeB = IncidentType::factory()->create(['incident_category_id' => $category->id, 'sort_order' => 1]);
    $typeC = IncidentType::factory()->create(['incident_category_id' => $category->id, 'sort_order' => 2]);

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.reorder'), [
            'ids' => [$typeC->id, $typeA->id, $typeB->id],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($typeC->fresh()->sort_order)->toBe(0);
    expect($typeA->fresh()->sort_order)->toBe(1);
    expect($typeB->fresh()->sort_order)->toBe(2);
});
