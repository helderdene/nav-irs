<?php

use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;

test('type can be created with factory', function () {
    $type = IncidentType::factory()->create();

    expect(IncidentType::count())->toBe(1)
        ->and($type)->toBeInstanceOf(IncidentType::class);
});

test('slug is auto-generated from name on creation', function () {
    $type = IncidentType::factory()->create(['name' => 'Violation w/ OVR', 'slug' => null]);

    expect($type->slug)->toBe('violation-w-ovr');
});

test('slug is not overwritten if explicitly provided', function () {
    $type = IncidentType::factory()->create(['name' => 'Some Type', 'slug' => 'custom-slug']);

    expect($type->slug)->toBe('custom-slug');
});

test('type belongsTo category', function () {
    $type = IncidentType::factory()->create();

    expect($type->category)->toBeInstanceOf(IncidentCategory::class);
});

test('type has hasMany incidents', function () {
    $type = IncidentType::factory()->create();
    Incident::factory()->count(2)->create(['incident_type_id' => $type->id]);

    expect($type->incidents)->toHaveCount(2);
});

test('field_schema is cast to array', function () {
    $schema = [
        ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
    ];
    $type = IncidentType::factory()->create(['field_schema' => $schema]);

    $type->refresh();

    expect($type->field_schema)->toBeArray()
        ->and($type->field_schema)->toBe($schema);
});

test('allowed_roles is cast to array', function () {
    $roles = ['admin', 'operator'];
    $type = IncidentType::factory()->create(['allowed_roles' => $roles]);

    $type->refresh();

    expect($type->allowed_roles)->toBeArray()
        ->and($type->allowed_roles)->toBe($roles);
});

test('is_active is cast to boolean', function () {
    $type = IncidentType::factory()->create(['is_active' => true]);

    $type->refresh();

    expect($type->is_active)->toBeBool()
        ->and($type->is_active)->toBeTrue();
});

test('scopeActive filters inactive types', function () {
    IncidentType::factory()->create(['is_active' => true]);
    IncidentType::factory()->create(['is_active' => false]);

    expect(IncidentType::query()->active()->count())->toBe(1);
});

test('inactive factory state works', function () {
    $type = IncidentType::factory()->inactive()->create();

    expect($type->is_active)->toBeFalse();
});

test('type soft deletes', function () {
    $type = IncidentType::factory()->create();

    $type->delete();

    expect($type->trashed())->toBeTrue()
        ->and(IncidentType::withTrashed()->count())->toBe(1)
        ->and(IncidentType::count())->toBe(0);
});
