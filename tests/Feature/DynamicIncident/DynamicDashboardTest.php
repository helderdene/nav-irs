<?php

use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');

    $this->admin = User::factory()->create(['name' => 'Admin User']);
    $this->admin->assignRole('admin');

    $this->barangayA = Barangay::factory()->create(['name' => 'Alpha', 'is_active' => true]);
    $this->barangayB = Barangay::factory()->create(['name' => 'Bravo', 'is_active' => true]);
    $this->operator = Operator::factory()->create(['is_active' => true]);

    $this->category = IncidentCategory::factory()->create([
        'name' => 'Enforcement',
        'color' => 'blue',
        'sort_order' => 1,
    ]);

    $this->typeA = IncidentType::factory()->create([
        'name' => 'Violation',
        'icon' => 'AlertTriangle',
        'incident_category_id' => $this->category->id,
        'sort_order' => 1,
        'is_active' => true,
        'allowed_roles' => ['admin', 'operator', 'enforcer'],
    ]);

    $this->typeB = IncidentType::factory()->create([
        'name' => 'CCTV Request',
        'icon' => 'Video',
        'incident_category_id' => $this->category->id,
        'sort_order' => 2,
        'is_active' => true,
        'allowed_roles' => ['admin', 'operator'],
    ]);
});

test('it returns dynamic type counts from unified incidents table', function () {
    Incident::factory()->count(3)->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Incident::factory()->count(2)->create([
        'incident_type_id' => $this->typeB->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('typeCounts')
            ->where('typeCounts', fn ($typeCounts) => collect($typeCounts)->firstWhere('name', 'Violation')['count'] === 3
                && collect($typeCounts)->firstWhere('name', 'CCTV Request')['count'] === 2
                && collect($typeCounts)->firstWhere('name', 'Total')['count'] === 5
            )
        );
});

test('it filters dashboard by incident type', function () {
    Incident::factory()->count(3)->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Incident::factory()->count(2)->create([
        'incident_type_id' => $this->typeB->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard', ['incident_type_id' => $this->typeA->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.incident_type_id', $this->typeA->id)
            ->where('typeCounts', fn ($typeCounts) => collect($typeCounts)->firstWhere('name', 'Violation')['count'] === 3
                && collect($typeCounts)->firstWhere('name', 'CCTV Request')['count'] === 0
                && collect($typeCounts)->firstWhere('name', 'Total')['count'] === 3
            )
        );
});

test('it filters dashboard by incident category', function () {
    $otherCategory = IncidentCategory::factory()->create([
        'name' => 'Safety',
        'color' => 'green',
        'sort_order' => 2,
    ]);

    $typeC = IncidentType::factory()->create([
        'name' => 'Accident',
        'icon' => 'Car',
        'incident_category_id' => $otherCategory->id,
        'sort_order' => 3,
        'is_active' => true,
    ]);

    Incident::factory()->count(2)->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Incident::factory()->count(1)->create([
        'incident_type_id' => $typeC->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard', ['incident_category_id' => $this->category->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.incident_category_id', $this->category->id)
            ->where('typeCounts', fn ($typeCounts) => collect($typeCounts)->firstWhere('name', 'Violation')['count'] === 2
                && collect($typeCounts)->firstWhere('name', 'Accident')['count'] === 0
            )
        );
});

test('it returns monthly trend data grouped by type', function () {
    $year = now()->year;

    Incident::factory()->create([
        'incident_type_id' => $this->typeA->id,
        'date' => "{$year}-01-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Incident::factory()->count(2)->create([
        'incident_type_id' => $this->typeB->id,
        'date' => "{$year}-03-10",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('monthlyTrend', 12)
            ->where('monthlyTrend.0.month', 'January')
            ->where('monthlyTrend.2.month', 'March')
        );
});

test('it returns incidents by type chart data', function () {
    Incident::factory()->count(3)->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('incidentsByType')
            ->where('incidentsByType', fn ($data) => collect($data)->contains(fn ($item) => $item['label'] === 'Violation'
                && $item['count'] === 3
                && isset($item['color'])
            ))
        );
});

test('it returns barangay breakdown with type breakdown', function () {
    Incident::factory()->count(3)->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Incident::factory()->create([
        'incident_type_id' => $this->typeB->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('barangayBreakdown')
            ->where('barangayBreakdown', fn ($data) => collect($data)->firstWhere('name', 'Alpha')['total'] === 4
                && is_array(collect($data)->firstWhere('name', 'Alpha')['type_breakdown'])
            )
        );
});

test('it returns operator performance across all types', function () {
    Incident::factory()->count(2)->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    Incident::factory()->create([
        'incident_type_id' => $this->typeB->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('operatorPerformance')
            ->where('operatorPerformance', fn ($data) => collect($data)->first()['total'] === 3
            )
        );
});

test('it shows activity feed with log_name=incident only', function () {
    // Create an incident (will auto-log with log_name='incident')
    Incident::factory()->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->admin->id,
    ]);

    // Manually insert old-style activity log entry
    \Spatie\Activitylog\Models\Activity::create([
        'log_name' => 'cctv_request',
        'description' => 'Created old style',
        'event' => 'created',
        'subject_type' => 'cctv_request',
        'subject_id' => 999,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('recentActivity')
            ->where('recentActivity', fn ($data) => collect($data)->every(fn ($item) => isset($item['type_name']) && isset($item['type_color']))
            )
        );
});

test('it returns enforcer dashboard with allowed types only', function () {
    $enforcerOperator = Operator::factory()->create(['is_active' => true]);
    $enforcerUser = User::factory()->create([
        'name' => 'Enforcer Juan',
        'operator_id' => $enforcerOperator->id,
    ]);
    $enforcerUser->assignRole('enforcer');

    // typeA has enforcer in allowed_roles, typeB does not
    Incident::factory()->create([
        'incident_type_id' => $this->typeA->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $enforcerOperator->id,
        'created_by' => $enforcerUser->id,
    ]);

    Incident::factory()->create([
        'incident_type_id' => $this->typeB->id,
        'date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $enforcerOperator->id,
        'created_by' => $enforcerUser->id,
    ]);

    $this->actingAs($enforcerUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('EnforcerDashboard')
            ->has('typeCounts')
            ->where('typeCounts', fn ($typeCounts) => collect($typeCounts)->every(fn ($tc) => $tc['name'] === 'Violation')
                && collect($typeCounts)->count() === 1
            )
            ->has('totalThisYear')
            ->has('recentActivity')
        );
});

test('it returns dynamic filter dropdown options', function () {
    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('incidentTypes')
            ->has('incidentCategories')
            ->where('incidentTypes', fn ($types) => collect($types)->count() >= 2)
            ->where('incidentCategories', fn ($cats) => collect($cats)->count() >= 1)
        );
});
