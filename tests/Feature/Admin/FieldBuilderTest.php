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

it('rejects non-admin from viewing field builder page', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $type = IncidentType::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.incident-types.fields', $type))
        ->assertForbidden();
});

it('allows admin to view field builder page', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = IncidentCategory::factory()->create();
    $type = IncidentType::factory()->create(['incident_category_id' => $category->id]);

    $this->actingAs($admin)
        ->get(route('admin.incident-types.fields', $type))
        ->assertSuccessful();
});

it('allows admin to update field schema with text field', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $schema = [
        ['key' => 'notes', 'type' => 'text', 'label' => 'Notes', 'required' => false, 'sort_order' => 1],
    ];

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => $schema,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->field_schema)->toBe($schema);
});

it('allows admin to update field schema with select field and options', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $schema = [
        [
            'key' => 'violation_type',
            'type' => 'select',
            'label' => 'Violation Type',
            'required' => true,
            'sort_order' => 1,
            'options' => ['Speeding', 'Reckless Driving'],
        ],
    ];

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => $schema,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->field_schema)->toBe($schema);
});

it('allows admin to update field schema with combobox field', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $schema = [
        [
            'key' => 'vehicle_type',
            'type' => 'combobox',
            'label' => 'Vehicle Type',
            'required' => true,
            'sort_order' => 1,
            'options' => ['Car', 'Truck'],
            'allow_custom' => true,
        ],
    ];

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => $schema,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->field_schema)->toBe($schema);
});

it('persists required and optional field settings', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $schema = [
        ['key' => 'name', 'type' => 'text', 'label' => 'Full Name', 'required' => true, 'sort_order' => 1],
        ['key' => 'notes', 'type' => 'textarea', 'label' => 'Notes', 'required' => false, 'sort_order' => 2],
    ];

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => $schema,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->field_schema[0]['required'])->toBeTrue();
    expect($type->field_schema[1]['required'])->toBeFalse();
});

it('preserves sort_order in field schema', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $schema = [
        ['key' => 'field_a', 'type' => 'text', 'label' => 'Field A', 'required' => true, 'sort_order' => 1],
        ['key' => 'field_b', 'type' => 'number', 'label' => 'Field B', 'required' => false, 'sort_order' => 2],
        ['key' => 'field_c', 'type' => 'date', 'label' => 'Field C', 'required' => false, 'sort_order' => 3],
    ];

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => $schema,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->field_schema[0]['sort_order'])->toBe(1);
    expect($type->field_schema[1]['sort_order'])->toBe(2);
    expect($type->field_schema[2]['sort_order'])->toBe(3);
});

it('allows reordering fields by updating sort_order values', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $originalSchema = [
        ['key' => 'first', 'type' => 'text', 'label' => 'First', 'required' => true, 'sort_order' => 1],
        ['key' => 'second', 'type' => 'text', 'label' => 'Second', 'required' => false, 'sort_order' => 2],
    ];

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => $originalSchema,
        ])
        ->assertRedirect();

    // Reorder: swap sort_order values
    $reorderedSchema = [
        ['key' => 'second', 'type' => 'text', 'label' => 'Second', 'required' => false, 'sort_order' => 1],
        ['key' => 'first', 'type' => 'text', 'label' => 'First', 'required' => true, 'sort_order' => 2],
    ];

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => $reorderedSchema,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $type->refresh();
    expect($type->field_schema[0]['key'])->toBe('second');
    expect($type->field_schema[0]['sort_order'])->toBe(1);
    expect($type->field_schema[1]['key'])->toBe('first');
    expect($type->field_schema[1]['sort_order'])->toBe(2);
});

it('rejects invalid field schema missing required keys', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => [
                ['key' => 'notes'],
            ],
        ])
        ->assertSessionHasErrors('field_schema');
});

it('rejects field schema with duplicate keys', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => [
                ['key' => 'notes', 'type' => 'text', 'label' => 'Notes', 'required' => false, 'sort_order' => 1],
                ['key' => 'notes', 'type' => 'textarea', 'label' => 'More Notes', 'required' => false, 'sort_order' => 2],
            ],
        ])
        ->assertSessionHasErrors('field_schema');
});

it('rejects select field without options', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $type = IncidentType::factory()->create(['field_schema' => []]);

    $this->actingAs($admin)
        ->patch(route('admin.incident-types.update-field-schema', $type), [
            'field_schema' => [
                ['key' => 'category', 'type' => 'select', 'label' => 'Category', 'required' => true, 'sort_order' => 1],
            ],
        ])
        ->assertSessionHasErrors('field_schema');
});
