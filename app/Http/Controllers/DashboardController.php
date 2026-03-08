<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $service): Response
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
        ]);
    }
}
