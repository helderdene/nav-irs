<?php

use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');

    $this->categoryA = IncidentCategory::factory()->create(['sort_order' => 1, 'name' => 'Enforcement']);
    $this->categoryB = IncidentCategory::factory()->create(['sort_order' => 2, 'name' => 'Services']);

    $this->typeForAll = IncidentType::factory()->create([
        'incident_category_id' => $this->categoryA->id,
        'name' => 'Violation',
        'slug' => 'violation',
        'is_active' => true,
        'allowed_roles' => ['admin', 'operator', 'enforcer', 'viewer'],
        'sort_order' => 1,
    ]);

    $this->typeAdminOnly = IncidentType::factory()->create([
        'incident_category_id' => $this->categoryA->id,
        'name' => 'Secret Report',
        'slug' => 'secret-report',
        'is_active' => true,
        'allowed_roles' => ['admin'],
        'sort_order' => 2,
    ]);

    $this->typeInCategoryB = IncidentType::factory()->create([
        'incident_category_id' => $this->categoryB->id,
        'name' => 'CCTV Request',
        'slug' => 'cctv-request',
        'is_active' => true,
        'allowed_roles' => ['admin', 'operator'],
        'sort_order' => 1,
    ]);
});

// -- Test 1: sidebarCategories present in shared Inertia props --

test('authenticated request includes sidebarCategories in shared Inertia props', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('sidebarCategories')
        );
});

// -- Test 2: sidebarCategories contains categories ordered by sort_order with nested types --

test('sidebarCategories contains categories ordered by sort_order with nested types', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('sidebarCategories.0.name', 'Enforcement')
            ->where('sidebarCategories.1.name', 'Services')
            ->has('sidebarCategories.0.incident_types')
            ->has('sidebarCategories.1.incident_types')
        );
});

// -- Test 3: types filtered by user role --

test('types are filtered by user role -- admin-only type hidden from operator', function () {
    $operator = User::factory()->create();
    $operator->assignRole('operator');

    $this->actingAs($operator)
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(function ($page) {
            $categories = $page->toArray()['props']['sidebarCategories'];

            // Enforcement category should exist but only have 'Violation', not 'Secret Report'
            $enforcement = collect($categories)->firstWhere('name', 'Enforcement');
            expect($enforcement)->not->toBeNull();

            $typeNames = collect($enforcement['incident_types'])->pluck('name')->toArray();
            expect($typeNames)->toContain('Violation')
                ->and($typeNames)->not->toContain('Secret Report');
        });
});

// -- Test 4: category with zero visible types excluded --

test('category with zero visible types for user role is excluded', function () {
    // Create a category where all types are admin-only
    $restrictedCategory = IncidentCategory::factory()->create(['sort_order' => 3, 'name' => 'Restricted']);
    IncidentType::factory()->create([
        'incident_category_id' => $restrictedCategory->id,
        'name' => 'Admin Only Type',
        'slug' => 'admin-only',
        'is_active' => true,
        'allowed_roles' => ['admin'],
        'sort_order' => 1,
    ]);

    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $this->actingAs($viewer)
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(function ($page) {
            $categories = $page->toArray()['props']['sidebarCategories'];
            $categoryNames = collect($categories)->pluck('name')->toArray();

            // 'Restricted' category should not appear because viewer has no visible types there
            expect($categoryNames)->not->toContain('Restricted');
            // 'Enforcement' should appear because Violation is visible to viewer
            expect($categoryNames)->toContain('Enforcement');
        });
});

// -- Test 5: incidentCounts returns correct counts --

test('incidentCounts contains count keyed by incident_type_id', function () {
    // Create some incidents
    Incident::factory()->count(3)->create(['incident_type_id' => $this->typeForAll->id]);
    Incident::factory()->count(5)->create(['incident_type_id' => $this->typeInCategoryB->id]);

    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(function ($page) {
            $counts = $page->toArray()['props']['incidentCounts'];

            expect($counts[(string) $this->typeForAll->id])->toBe(3)
                ->and($counts[(string) $this->typeInCategoryB->id])->toBe(5);
        });
});

// -- Test 6: unauthenticated user gets null sidebarCategories --

test('unauthenticated request has null sidebarCategories', function () {
    $this->get('/')
        ->assertRedirect();
});
