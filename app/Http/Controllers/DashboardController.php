<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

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

    private function enforcerDashboard(User $user): Response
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

        // Get incident types allowed for enforcers
        $allowedTypes = IncidentType::query()->active()->ordered()
            ->with('category:id,color')
            ->get()
            ->filter(fn (IncidentType $t) => in_array('enforcer', $t->allowed_roles ?? []));

        $allowedTypeIds = $allowedTypes->pluck('id')->all();

        // Get today counts grouped by type
        $todayCounts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count')
            ->where('operator_id', $operatorId)
            ->whereDate('date', $today)
            ->whereIn('incident_type_id', $allowedTypeIds)
            ->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        // Get year-to-date counts grouped by type
        $yearCounts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count')
            ->where('operator_id', $operatorId)
            ->where('date', '>=', $yearStart)
            ->whereIn('incident_type_id', $allowedTypeIds)
            ->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        $typeCounts = $allowedTypes->map(fn (IncidentType $type) => [
            'id' => $type->id,
            'name' => $type->name,
            'icon' => $type->icon,
            'color' => $type->category?->color ?? 'slate',
            'today_count' => (int) $todayCounts->get($type->id, 0),
            'year_count' => (int) $yearCounts->get($type->id, 0),
        ])->values()->all();

        $totalThisYear = collect($typeCounts)->sum('year_count');

        $team = $user->operator?->team;

        // Recent activity from activity log for this user's incidents
        $recentActivities = Activity::query()
            ->with('subject')
            ->where('log_name', 'incident')
            ->where('causer_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        $incidentIds = $recentActivities->pluck('subject_id')->filter()->unique();
        $incidents = Incident::query()
            ->whereIn('id', $incidentIds)
            ->with(['incidentType.category:id,color', 'barangay:id,name'])
            ->get()
            ->keyBy('id');

        $recentActivity = $recentActivities->map(function (Activity $a) use ($incidents) {
            $incident = $incidents->get($a->subject_id);
            $type = $incident?->incidentType;

            $summary = '';
            if ($incident?->custom_fields) {
                $firstField = collect($incident->custom_fields)->first();
                if (is_string($firstField)) {
                    $summary = mb_strlen($firstField) > 50 ? mb_substr($firstField, 0, 50).'...' : $firstField;
                }
            }

            return [
                'id' => $a->id,
                'doc_number' => $incident?->doc_number ?? '',
                'type_name' => $type?->name ?? 'Unknown',
                'type_icon' => $type?->icon ?? 'FileText',
                'type_color' => $type?->category?->color ?? 'slate',
                'time' => $incident?->time ?? '',
                'location' => $incident?->barangay?->name
                    ? ($incident->location.', '.$incident->barangay->name)
                    : ($incident?->location ?? ''),
                'date' => $incident?->date?->toDateString() ?? '',
                'custom_fields_summary' => $summary,
            ];
        })->values();

        return Inertia::render('EnforcerDashboard', [
            'greeting' => $greeting,
            'userName' => $firstName,
            'currentDate' => now()->format('F j, Y'),
            'typeCounts' => $typeCounts,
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
            'incident_type_id' => 'nullable|integer',
            'incident_category_id' => 'nullable|integer',
        ]);

        $filters = [
            'year' => (int) ($validated['year'] ?? now()->year),
            'month' => isset($validated['month']) ? (int) $validated['month'] : null,
            'barangay_id' => isset($validated['barangay_id']) ? (int) $validated['barangay_id'] : null,
            'incident_type_id' => isset($validated['incident_type_id']) ? (int) $validated['incident_type_id'] : null,
            'incident_category_id' => isset($validated['incident_category_id']) ? (int) $validated['incident_category_id'] : null,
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

        $incidentTypes = IncidentType::query()->active()->ordered()->get(['id', 'name', 'slug']);
        $incidentCategories = IncidentCategory::query()->ordered()->get(['id', 'name']);

        $user = $request->user();
        $firstName = explode(' ', $user->name)[0];

        return Inertia::render('Dashboard', [
            'greeting' => $greeting,
            'userName' => $firstName,
            'currentDate' => now()->format('F j, Y'),
            'filters' => $filters,
            'availableYears' => $availableYears,
            'barangays' => $barangays,
            'incidentTypes' => $incidentTypes,
            'incidentCategories' => $incidentCategories,
            'typeCounts' => $service->getTypeCounts($filters),
            'monthlyTrend' => $service->getMonthlyTrend($filters),
            'incidentsByType' => $service->getIncidentsByType($filters),
            'barangayBreakdown' => $service->getBarangayBreakdown($filters),
            'operatorPerformance' => $service->getOperatorPerformance($filters),
            'recentActivity' => $service->getRecentActivity($filters),
            'ticketSummary' => $service->getTicketSummary($filters),
            'departmentPerformance' => $user->hasAnyRole(['admin', 'operator'])
                ? $service->getTicketsByDepartment($filters)
                : [],
            'needsResolution' => $service->getNeedsResolution($filters),
        ]);
    }
}
