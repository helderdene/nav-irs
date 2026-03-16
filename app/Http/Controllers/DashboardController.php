<?php

namespace App\Http\Controllers;

use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\Violation;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $service): Response
    {
        $user = $request->user();

        if ($user->hasRole('enforcer')) {
            return $this->enforcerDashboard($user);
        }

        return $this->adminDashboard($request, $service);
    }

    private function enforcerDashboard(\App\Models\User $user): Response
    {
        $firstName = explode(' ', $user->name)[0];
        $hour = Carbon::now()->hour;
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        $today = Carbon::today();
        $yearStart = Carbon::now()->startOfYear();
        $operatorId = $user->operator_id;

        $violationsToday = Violation::query()
            ->where('operator_id', $operatorId)
            ->whereDate('violation_date', $today)
            ->count();

        $apprehensionsToday = Apprehension::query()
            ->where('operator_id', $operatorId)
            ->whereDate('apprehension_date', $today)
            ->count();

        $totalThisYear = Violation::query()
            ->where('operator_id', $operatorId)
            ->whereDate('violation_date', '>=', $yearStart)
            ->count()
            + Apprehension::query()
                ->where('operator_id', $operatorId)
                ->whereDate('apprehension_date', '>=', $yearStart)
                ->count();

        $team = $user->operator?->team;

        $recentViolations = Violation::query()
            ->with('barangay:id,name')
            ->where('operator_id', $operatorId)
            ->latest('violation_date')
            ->latest('time')
            ->limit(10)
            ->get(['id', 'doc_number', 'violation_type', 'vehicle_type', 'plate_number', 'time', 'location', 'barangay_id', 'has_ovr', 'violation_date']);

        $recentApprehensions = Apprehension::query()
            ->with('barangay:id,name')
            ->where('operator_id', $operatorId)
            ->latest('apprehension_date')
            ->latest('time')
            ->limit(10)
            ->get(['id', 'doc_number', 'violation_type', 'vehicle_type', 'plate_number', 'time', 'location', 'barangay_id', 'apprehension_date']);

        $recentActivity = $recentViolations->map(fn ($v) => [
            'id' => $v->id,
            'type' => 'violation',
            'doc_number' => $v->doc_number,
            'violation_type' => $v->violation_type,
            'vehicle_type' => $v->vehicle_type,
            'plate_number' => $v->plate_number,
            'time' => $v->time,
            'location' => $v->barangay?->name ? $v->location.', '.$v->barangay->name : $v->location,
            'has_ovr' => $v->has_ovr,
            'date' => $v->violation_date->toDateString(),
        ])->merge($recentApprehensions->map(fn ($a) => [
            'id' => $a->id,
            'type' => 'apprehension',
            'doc_number' => $a->doc_number,
            'violation_type' => $a->violation_type,
            'vehicle_type' => $a->vehicle_type,
            'plate_number' => $a->plate_number,
            'time' => $a->time,
            'location' => $a->barangay?->name ? $a->location.', '.$a->barangay->name : $a->location,
            'has_ovr' => true,
            'date' => $a->apprehension_date->toDateString(),
        ]))->sortByDesc('date')->sortByDesc('time')->take(10)->values();

        return Inertia::render('EnforcerDashboard', [
            'greeting' => $greeting,
            'userName' => $firstName,
            'currentDate' => now()->format('F j, Y'),
            'violationsToday' => $violationsToday,
            'apprehensionsToday' => $apprehensionsToday,
            'totalThisYear' => $totalThisYear,
            'team' => $team,
            'recentActivity' => $recentActivity,
        ]);
    }

    private function adminDashboard(Request $request, DashboardService $service): Response
    {
        $validated = $request->validate([
            'year' => 'integer|min:2020|max:2099',
            'month' => 'nullable|integer|min:1|max:12',
            'barangay_id' => 'nullable|exists:barangays,id',
        ]);

        $filters = [
            'year' => (int) ($validated['year'] ?? now()->year),
            'month' => isset($validated['month']) ? (int) $validated['month'] : null,
            'barangay_id' => isset($validated['barangay_id']) ? (int) $validated['barangay_id'] : null,
        ];

        $hour = Carbon::now()->hour;
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        $availableYears = $service->getAvailableYears();

        $barangays = Barangay::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $user = $request->user();
        $firstName = explode(' ', $user->name)[0];

        return Inertia::render('Dashboard', [
            'greeting' => $greeting,
            'userName' => $firstName,
            'currentDate' => now()->format('F j, Y'),
            'filters' => $filters,
            'availableYears' => $availableYears,
            'barangays' => $barangays,
            'dashboardCounts' => $service->getModuleCounts($filters),
            'monthlyRequests' => $service->getMonthlyRequestCounts($filters['year'], $filters['barangay_id']),
            'resultBreakdown' => $service->getResultBreakdown($filters),
            'topCaseTypes' => $service->getTopCaseTypes($filters),
            'violationsByType' => $service->getViolationsByType($filters),
            'barangayBreakdown' => $service->getBarangayBreakdown($filters),
            'operatorPerformance' => $service->getOperatorPerformance($filters),
            'recentActivity' => $service->getRecentActivity($filters),
            'ticketSummary' => $service->getTicketSummary($filters),
            'departmentPerformance' => $user->hasAnyRole(['admin', 'operator'])
                ? $service->getTicketsByDepartment($filters)
                : [],
            'unresolvedTickets' => $service->getUnresolvedTickets($filters),
        ]);
    }
}
