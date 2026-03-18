<?php

use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Maria Santos']);
    $this->barangayA = Barangay::factory()->create(['name' => 'Alpha', 'is_active' => true]);
    $this->barangayB = Barangay::factory()->create(['name' => 'Bravo', 'is_active' => true]);
    $this->operator = Operator::factory()->create(['is_active' => true]);

    $this->category = IncidentCategory::factory()->create([
        'name' => 'Operations',
        'color' => 'blue',
        'sort_order' => 1,
    ]);

    $this->incidentType = IncidentType::factory()->create([
        'name' => 'Test Type',
        'icon' => 'FileText',
        'incident_category_id' => $this->category->id,
        'sort_order' => 1,
        'is_active' => true,
    ]);
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs($this->user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('dashboard returns all expected inertia props', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('greeting')
            ->has('userName')
            ->has('currentDate')
            ->has('filters')
            ->has('availableYears')
            ->has('barangays')
            ->has('typeCounts')
            ->has('monthlyTrend')
            ->has('incidentsByType')
            ->has('barangayBreakdown')
            ->has('operatorPerformance')
            ->has('recentActivity')
            ->has('incidentTypes')
            ->has('incidentCategories')
        );
});

test('DASH-01: type counts reflect correct totals', function () {
    Incident::factory()->count(3)->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('typeCounts', fn ($typeCounts) => collect($typeCounts)->firstWhere('name', 'Test Type')['count'] === 3
                && collect($typeCounts)->firstWhere('name', 'Total')['count'] === 3
            )
        );
});

test('DASH-09: year filter restricts type counts', function () {
    $previousYear = now()->year - 1;

    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => "{$previousYear}-06-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard', ['year' => $previousYear]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('typeCounts', fn ($typeCounts) => collect($typeCounts)->firstWhere('name', 'Test Type')['count'] === 1)
            ->where('filters.year', $previousYear)
        );
});

test('DASH-09: barangay filter restricts counts to specific barangay', function () {
    Incident::factory()->count(2)->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayB->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard', ['barangay_id' => $this->barangayA->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('typeCounts', fn ($typeCounts) => collect($typeCounts)->firstWhere('name', 'Total')['count'] === 2)
            ->where('filters.barangay_id', $this->barangayA->id)
        );
});

test('greeting and user info are returned correctly', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('greeting', fn ($value) => in_array($value, ['Good morning', 'Good afternoon', 'Good evening']))
            ->where('userName', 'Maria')
            ->has('currentDate')
        );
});

test('available years includes years with data', function () {
    $previousYear = now()->year - 1;

    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => "{$previousYear}-06-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Incident::factory()->create([
        'incident_type_id' => $this->incidentType->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('availableYears', fn ($years) => collect($years)->contains(now()->year) && collect($years)->contains($previousYear))
        );
});

test('barangay filter dropdown includes active barangays', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('barangays', 2)
        );
});
