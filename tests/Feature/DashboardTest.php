<?php

use App\Enums\CctvRequestResult;
use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\Operator;
use App\Models\User;
use App\Models\Violation;

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Maria Santos']);
    $this->barangayA = Barangay::factory()->create(['name' => 'Alpha', 'is_active' => true]);
    $this->barangayB = Barangay::factory()->create(['name' => 'Bravo', 'is_active' => true]);
    $this->operator = Operator::factory()->create(['is_active' => true]);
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
            ->has('dashboardCounts')
            ->has('monthlyRequests')
            ->has('resultBreakdown')
            ->has('topCaseTypes')
            ->has('violationsByType')
            ->has('barangayBreakdown')
            ->has('operatorPerformance')
            ->has('recentActivity')
        );
});

test('DASH-01: module counts reflect correct totals', function () {
    $now = now();

    CctvRequest::factory()->create([
        'request_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Violation::factory()->count(2)->create([
        'violation_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Accident::factory()->create([
        'accident_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Apprehension::factory()->create([
        'apprehension_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboardCounts.cctvRequests.count', 1)
            ->where('dashboardCounts.violations.count', 2)
            ->where('dashboardCounts.accidents.count', 1)
            ->where('dashboardCounts.apprehensions.count', 1)
            ->where('dashboardCounts.wasteDisposals.count', 0)
            ->where('dashboardCounts.electricalIncidents.count', 0)
            ->where('dashboardCounts.total.count', 5)
        );
});

test('DASH-01: trend calculation compares current vs previous month', function () {
    $currentMonth = now()->month;
    $currentYear = now()->year;
    $previousMonth = $currentMonth === 1 ? 12 : $currentMonth - 1;
    $previousYear = $currentMonth === 1 ? $currentYear - 1 : $currentYear;

    // 3 CCTV requests for current month
    CctvRequest::factory()->count(3)->create([
        'request_date' => now()->startOfMonth(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    // 1 CCTV request for previous month
    CctvRequest::factory()->create([
        'request_date' => now()->setYear($previousYear)->setMonth($previousMonth)->startOfMonth(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboardCounts.cctvRequests.trend', 2)
        );
});

test('DASH-02: monthly requests returns 12-element array', function () {
    $year = now()->year;

    // 2 requests in January
    CctvRequest::factory()->count(2)->create([
        'request_date' => "{$year}-01-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    // 1 request in March
    CctvRequest::factory()->create([
        'request_date' => "{$year}-03-10",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('monthlyRequests', 12)
            ->where('monthlyRequests.0', 2)
            ->where('monthlyRequests.1', 0)
            ->where('monthlyRequests.2', 1)
        );
});

test('DASH-03: result breakdown returns positive, negative, pending counts', function () {
    $now = now();

    CctvRequest::factory()->count(2)->create([
        'request_date' => $now,
        'result' => CctvRequestResult::Positive,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    CctvRequest::factory()->create([
        'request_date' => $now,
        'result' => CctvRequestResult::Negative,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    CctvRequest::factory()->create([
        'request_date' => $now,
        'result' => CctvRequestResult::Pending,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('resultBreakdown.positive', 2)
            ->where('resultBreakdown.negative', 1)
            ->where('resultBreakdown.pending', 1)
        );
});

test('DASH-04: top case types returns sorted by count desc, max 10', function () {
    $now = now();

    CctvRequest::factory()->count(3)->create([
        'request_date' => $now,
        'case_type' => 'Theft',
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    CctvRequest::factory()->count(2)->create([
        'request_date' => $now,
        'case_type' => 'Robbery / Hold-up',
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    CctvRequest::factory()->create([
        'request_date' => $now,
        'case_type' => 'Missing Person',
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('topCaseTypes', 3)
            ->where('topCaseTypes.0.label', 'Theft')
            ->where('topCaseTypes.0.count', 3)
            ->where('topCaseTypes.1.label', 'Robbery / Hold-up')
            ->where('topCaseTypes.1.count', 2)
            ->where('topCaseTypes.2.label', 'Missing Person')
            ->where('topCaseTypes.2.count', 1)
        );
});

test('DASH-05: violations by type returns grouped counts', function () {
    $now = now();

    Violation::factory()->count(3)->create([
        'violation_date' => $now,
        'violation_type' => 'Illegal Parking',
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Violation::factory()->create([
        'violation_date' => $now,
        'violation_type' => 'No Helmet',
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('violationsByType', 2)
            ->where('violationsByType.0.label', 'Illegal Parking')
            ->where('violationsByType.0.count', 3)
            ->where('violationsByType.1.label', 'No Helmet')
            ->where('violationsByType.1.count', 1)
        );
});

test('DASH-06: barangay breakdown includes per-module counts', function () {
    $now = now();

    CctvRequest::factory()->count(2)->create([
        'request_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Violation::factory()->create([
        'violation_date' => $now,
        'barangay_id' => $this->barangayB->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('barangayBreakdown', 2)
            ->where('barangayBreakdown.0.name', 'Alpha')
            ->where('barangayBreakdown.0.cctv_requests_count', 2)
            ->where('barangayBreakdown.0.violations_count', 0)
            ->where('barangayBreakdown.1.name', 'Bravo')
            ->where('barangayBreakdown.1.cctv_requests_count', 0)
            ->where('barangayBreakdown.1.violations_count', 1)
        );
});

test('DASH-07: operator performance includes request and violation counts', function () {
    $now = now();

    CctvRequest::factory()->count(2)->create([
        'request_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Violation::factory()->create([
        'violation_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('operatorPerformance', 1)
            ->where('operatorPerformance.0.cctv_requests_count', 2)
            ->where('operatorPerformance.0.violations_count', 1)
            ->where('operatorPerformance.0.total', 3)
        );
});

test('DASH-08: activity feed shows recent entries with module names', function () {
    // Creating records via factory triggers LogsActivity,
    // so activity log entries are created automatically
    CctvRequest::factory()->create([
        'request_date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    Violation::factory()->create([
        'violation_date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('recentActivity', 2)
            ->where('recentActivity.0.module', fn ($value) => in_array($value, ['cctv_request', 'violation']))
            ->where('recentActivity.0.event', 'created')
            ->has('recentActivity.0.causer_name')
            ->has('recentActivity.0.created_at')
        );
});

test('DASH-09: year filter restricts all module counts', function () {
    $previousYear = now()->year - 1;

    // Record in previous year
    CctvRequest::factory()->create([
        'request_date' => "{$previousYear}-06-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    // Record in current year
    CctvRequest::factory()->create([
        'request_date' => now(),
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard', ['year' => $previousYear]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboardCounts.cctvRequests.count', 1)
            ->where('filters.year', $previousYear)
        );
});

test('DASH-09: month filter restricts counts to specific month', function () {
    $year = now()->year;

    CctvRequest::factory()->create([
        'request_date' => "{$year}-01-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    CctvRequest::factory()->create([
        'request_date' => "{$year}-03-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard', ['year' => $year, 'month' => 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboardCounts.cctvRequests.count', 1)
            ->where('filters.month', 1)
        );
});

test('DASH-09: barangay filter restricts counts to specific barangay', function () {
    $now = now();

    CctvRequest::factory()->count(2)->create([
        'request_date' => $now,
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    CctvRequest::factory()->create([
        'request_date' => $now,
        'barangay_id' => $this->barangayB->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard', ['barangay_id' => $this->barangayA->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('dashboardCounts.cctvRequests.count', 2)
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

    CctvRequest::factory()->create([
        'request_date' => "{$previousYear}-06-15",
        'barangay_id' => $this->barangayA->id,
        'operator_id' => $this->operator->id,
        'created_by' => $this->user->id,
    ]);

    CctvRequest::factory()->create([
        'request_date' => now(),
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
