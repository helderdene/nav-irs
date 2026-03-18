<?php

use App\Models\IncidentCategory;
use App\Models\IncidentType;
use Illuminate\Database\QueryException;

test('category can be created with factory', function () {
    $category = IncidentCategory::factory()->create();

    expect(IncidentCategory::count())->toBe(1)
        ->and($category)->toBeInstanceOf(IncidentCategory::class);
});

test('category has hasMany incidentTypes relationship', function () {
    $category = IncidentCategory::factory()->create();
    IncidentType::factory()->count(2)->create(['incident_category_id' => $category->id]);

    expect($category->incidentTypes)->toHaveCount(2);
});

test('category soft deletes', function () {
    $category = IncidentCategory::factory()->create();

    $category->delete();

    expect($category->trashed())->toBeTrue()
        ->and(IncidentCategory::withTrashed()->count())->toBe(1)
        ->and(IncidentCategory::count())->toBe(0);
});

test('category name is unique', function () {
    IncidentCategory::factory()->create(['name' => 'Traffic Enforcement']);

    expect(fn () => IncidentCategory::factory()->create(['name' => 'Traffic Enforcement']))
        ->toThrow(QueryException::class);
});

test('scopeOrdered returns categories sorted by sort_order', function () {
    IncidentCategory::factory()->create(['name' => 'Third', 'sort_order' => 3]);
    IncidentCategory::factory()->create(['name' => 'First', 'sort_order' => 1]);
    IncidentCategory::factory()->create(['name' => 'Second', 'sort_order' => 2]);

    $ordered = IncidentCategory::query()->ordered()->pluck('sort_order')->all();

    expect($ordered)->toBe([1, 2, 3]);
});
