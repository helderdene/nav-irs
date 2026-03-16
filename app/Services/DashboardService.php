<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\Department;
use App\Models\ElectricalIncident;
use App\Models\Operator;
use App\Models\Ticket;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class DashboardService
{
    /**
     * Apply year, month, and barangay filters to a query.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     */
    private function applyDateFilter(Builder $query, string $dateColumn, array $filters): Builder
    {
        return $query
            ->whereYear($dateColumn, $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth($dateColumn, $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id));
    }

    /**
     * Get module counts with trend comparison.
     *
     * Returns array with keys for each module containing count and trend.
     * Trend = current month count - previous month count.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     * @return array<string, array{count: int, trend: int}>
     */
    public function getModuleCounts(array $filters): array
    {
        $modules = [
            'cctvRequests' => [CctvRequest::class, 'request_date'],
            'violations' => [Violation::class, 'violation_date'],
            'apprehensions' => [Apprehension::class, 'apprehension_date'],
            'accidents' => [Accident::class, 'accident_date'],
            'wasteDisposals' => [WasteDisposal::class, 'incident_date'],
            'electricalIncidents' => [ElectricalIncident::class, 'incident_date'],
        ];

        $currentMonth = $filters['month'] ?? now()->month;
        $previousMonth = $currentMonth === 1 ? 12 : $currentMonth - 1;
        $previousYear = $currentMonth === 1 ? $filters['year'] - 1 : $filters['year'];

        $result = [];
        $totalCount = 0;
        $totalTrend = 0;

        foreach ($modules as $key => [$modelClass, $dateColumn]) {
            $currentCount = $modelClass::query()
                ->whereYear($dateColumn, $filters['year'])
                ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth($dateColumn, $m))
                ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
                ->count();

            $currentMonthCount = $modelClass::query()
                ->whereYear($dateColumn, $filters['year'])
                ->whereMonth($dateColumn, $currentMonth)
                ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
                ->count();

            $previousMonthCount = $modelClass::query()
                ->whereYear($dateColumn, $previousYear)
                ->whereMonth($dateColumn, $previousMonth)
                ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
                ->count();

            $trend = $currentMonthCount - $previousMonthCount;

            $result[$key] = [
                'count' => $currentCount,
                'trend' => $trend,
            ];

            $totalCount += $currentCount;
            $totalTrend += $trend;
        }

        $result['total'] = [
            'count' => $totalCount,
            'trend' => $totalTrend,
        ];

        return $result;
    }

    /**
     * Get monthly CCTV request counts for bar chart.
     *
     * Returns array of 12 values (index 0 = Jan, index 11 = Dec).
     *
     * @return list<int>
     */
    public function getMonthlyRequestCounts(int $year, ?int $barangayId): array
    {
        $monthExpr = $this->monthExpression('request_date');

        $query = CctvRequest::query()
            ->selectRaw("{$monthExpr} as month, COUNT(*) as count")
            ->whereYear('request_date', $year)
            ->when($barangayId, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->groupByRaw($monthExpr)
            ->pluck('count', 'month');

        return collect(range(1, 12))->map(
            fn (int $m) => (int) $query->get($m, 0)
        )->values()->all();
    }

    /**
     * Get result breakdown for CCTV requests (POSITIVE/NEGATIVE/PENDING).
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     * @return array{positive: int, negative: int, pending: int}
     */
    public function getResultBreakdown(array $filters): array
    {
        $query = CctvRequest::query();
        $this->applyDateFilter($query, 'request_date', $filters);

        $counts = $query
            ->selectRaw('result, COUNT(*) as count')
            ->groupBy('result')
            ->pluck('count', 'result');

        return [
            'positive' => (int) $counts->get('POSITIVE', 0),
            'negative' => (int) $counts->get('NEGATIVE', 0),
            'pending' => (int) $counts->get('PENDING', 0),
        ];
    }

    /**
     * Get top 10 case types from CCTV requests.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     * @return list<array{label: string, count: int}>
     */
    public function getTopCaseTypes(array $filters): array
    {
        $query = CctvRequest::query();
        $this->applyDateFilter($query, 'request_date', $filters);

        return $query
            ->selectRaw('case_type as label, COUNT(*) as count')
            ->whereNotNull('case_type')
            ->groupBy('case_type')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'count' => (int) $row->count])
            ->all();
    }

    /**
     * Get violations grouped by type.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     * @return list<array{label: string, count: int}>
     */
    public function getViolationsByType(array $filters): array
    {
        $query = Violation::query();
        $this->applyDateFilter($query, 'violation_date', $filters);

        return $query
            ->selectRaw('violation_type as label, COUNT(*) as count')
            ->whereNotNull('violation_type')
            ->groupBy('violation_type')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'count' => (int) $row->count])
            ->all();
    }

    /**
     * Get barangay breakdown with per-module withCount.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     */
    public function getBarangayBreakdown(array $filters): Collection
    {
        return Barangay::query()
            ->where('is_active', true)
            ->withCount([
                'cctvRequests' => fn (Builder $q) => $this->applyDateFilter($q, 'request_date', $filters),
                'violations' => fn (Builder $q) => $this->applyDateFilter($q, 'violation_date', $filters),
                'accidents' => fn (Builder $q) => $this->applyDateFilter($q, 'accident_date', $filters),
                'apprehensions' => fn (Builder $q) => $this->applyDateFilter($q, 'apprehension_date', $filters),
                'wasteDisposals' => fn (Builder $q) => $this->applyDateFilter($q, 'incident_date', $filters),
                'electricalIncidents' => fn (Builder $q) => $this->applyDateFilter($q, 'incident_date', $filters),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Barangay $barangay) {
                $barangay->total = $barangay->cctv_requests_count
                    + $barangay->violations_count
                    + $barangay->accidents_count
                    + $barangay->apprehensions_count
                    + $barangay->waste_disposals_count
                    + $barangay->electrical_incidents_count;

                return $barangay;
            });
    }

    /**
     * Get operator performance with request counts and last active.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     */
    public function getOperatorPerformance(array $filters): Collection
    {
        $lastActiveMap = Activity::query()
            ->select('causer_id', DB::raw('MAX(created_at) as last_active'))
            ->whereNotNull('causer_id')
            ->groupBy('causer_id')
            ->pluck('last_active', 'causer_id');

        return Operator::query()
            ->where('is_active', true)
            ->withCount([
                'cctvRequests' => fn (Builder $q) => $this->applyDateFilter($q, 'request_date', $filters),
                'violations' => fn (Builder $q) => $this->applyDateFilter($q, 'violation_date', $filters),
            ])
            ->get()
            ->map(function (Operator $operator) use ($lastActiveMap) {
                $total = $operator->cctv_requests_count + $operator->violations_count;

                return [
                    'id' => $operator->id,
                    'name' => $operator->name,
                    'cctv_requests_count' => $operator->cctv_requests_count,
                    'violations_count' => $operator->violations_count,
                    'total' => $total,
                    'last_active' => $lastActiveMap->get($operator->user?->id),
                ];
            })
            ->filter(fn (array $row) => $row['total'] > 0 || $row['last_active'] !== null)
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Get last 20 activity feed items across all modules.
     *
     * Note: Barangay filter is NOT applied to activity feed (would require
     * complex polymorphic join -- documented simplification in RESEARCH.md).
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     */
    public function getRecentActivity(array $filters): Collection
    {
        return Activity::query()
            ->with('causer')
            ->whereIn('log_name', [
                'cctv_request', 'violation', 'apprehension',
                'accident', 'waste_disposal', 'electrical_incident',
            ])
            ->whereYear('created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('created_at', $m))
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Activity $a) => [
                'id' => $a->id,
                'module' => $a->log_name,
                'event' => $a->event,
                'description' => $a->description,
                'causer_name' => $a->causer?->name ?? 'System',
                'created_at' => $a->created_at->toISOString(),
                'subject_type' => $a->subject_type,
                'subject_id' => $a->subject_id,
            ]);
    }

    /**
     * Get a DB-agnostic SQL expression for extracting the year from a date column.
     */
    private function yearExpression(string $column): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return "CAST(strftime('%Y', {$column}) AS INTEGER)";
        }

        return "YEAR({$column})";
    }

    /**
     * Get a DB-agnostic SQL expression for extracting the month from a date column.
     */
    private function monthExpression(string $column): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return "CAST(strftime('%m', {$column}) AS INTEGER)";
        }

        return "MONTH({$column})";
    }

    /**
     * Get distinct years from a date column in a DB-agnostic way.
     *
     * @return list<int>
     */
    public function getAvailableYears(): array
    {
        $yearExpr = $this->yearExpression('request_date');

        $years = CctvRequest::query()
            ->selectRaw("DISTINCT {$yearExpr} as year")
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all();

        if (empty($years)) {
            return [now()->year];
        }

        return $years;
    }

    /**
     * Get ticket status counts and average resolution time.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     * @return array{open: int, assigned: int, in_progress: int, avg_resolution_hours: float}
     */
    public function getTicketSummary(array $filters): array
    {
        $baseQuery = Ticket::query()
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph('ticketable', '*', fn (Builder $q) => $q->where('barangay_id', $id))
            )
            ->whereYear('created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('created_at', $m));

        $open = (clone $baseQuery)->where('status', TicketStatus::Open)->count();
        $assigned = (clone $baseQuery)->where('status', TicketStatus::Assigned)->count();
        $inProgress = (clone $baseQuery)->where('status', TicketStatus::InProgress)->count();

        // DB-agnostic avg resolution time via PHP-level calculation
        $resolvedTickets = (clone $baseQuery)
            ->whereNotNull('assigned_at')
            ->whereNotNull('resolved_at')
            ->get(['assigned_at', 'resolved_at']);

        $avgHours = $resolvedTickets->count() > 0
            ? $resolvedTickets->avg(fn (Ticket $t) => $t->assigned_at->diffInMinutes($t->resolved_at) / 60)
            : 0;

        return [
            'open' => $open,
            'assigned' => $assigned,
            'in_progress' => $inProgress,
            'avg_resolution_hours' => round((float) $avgHours, 1),
        ];
    }

    /**
     * Get department-level ticket metrics.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     */
    public function getTicketsByDepartment(array $filters): Collection
    {
        return Department::query()
            ->where('is_active', true)
            ->withCount([
                'tickets as assigned_count' => fn (Builder $q) => $this->applyTicketDateFilter($q, $filters),
                'tickets as resolved_count' => fn (Builder $q) => $this->applyTicketDateFilter($q, $filters)
                    ->where(fn (Builder $q) => $q->where('status', TicketStatus::Resolved)
                        ->orWhere('status', TicketStatus::Closed)),
            ])
            ->get()
            ->map(function (Department $dept) use ($filters) {
                $resolved = Ticket::query()
                    ->where('department_id', $dept->id)
                    ->whereNotNull('assigned_at')
                    ->whereNotNull('resolved_at')
                    ->whereYear('created_at', $filters['year'])
                    ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('created_at', $m))
                    ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph('ticketable', '*', fn (Builder $q) => $q->where('barangay_id', $id))
                    )
                    ->get(['assigned_at', 'resolved_at']);

                $avgHours = $resolved->count() > 0
                    ? round($resolved->avg(fn (Ticket $t) => $t->assigned_at->diffInMinutes($t->resolved_at) / 60), 1)
                    : null;

                return [
                    'id' => $dept->id,
                    'name' => $dept->name,
                    'assigned_count' => $dept->assigned_count,
                    'resolved_count' => $dept->resolved_count,
                    'avg_resolution_hours' => $avgHours,
                ];
            })
            ->filter(fn (array $row) => $row['assigned_count'] > 0 || $row['resolved_count'] > 0)
            ->sortByDesc('assigned_count')
            ->values();
    }

    private const INCIDENT_TYPE_LABELS = [
        'cctv_request' => 'CCTV Request',
        'violation' => 'Violation',
        'accident' => 'Accident',
        'apprehension' => 'Apprehension',
        'waste_disposal' => 'Waste Disposal',
        'electrical_incident' => 'Electrical Incident',
    ];

    /**
     * Get items needing resolution: unresolved tickets + unticketd incidents + pending-status incidents.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     */
    public function getNeedsResolution(array $filters): Collection
    {
        $items = collect();

        // 1. Unresolved tickets
        $tickets = Ticket::query()
            ->with('department:id,name')
            ->whereIn('status', [TicketStatus::Open, TicketStatus::Assigned, TicketStatus::InProgress])
            ->whereYear('created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('created_at', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph('ticketable', '*', fn (Builder $q) => $q->where('barangay_id', $id))
            )
            ->oldest('created_at')
            ->get();

        $ticketedIncidentIds = $tickets->pluck('ticketable_id', 'ticketable_type')->groupBy(fn ($v, $k) => $k);

        foreach ($tickets as $t) {
            $items->push([
                'id' => $t->id,
                'kind' => 'ticket',
                'reference' => $t->tracking_number,
                'status' => $t->status->value,
                'incident_type_label' => self::INCIDENT_TYPE_LABELS[$t->ticketable_type] ?? ucwords(str_replace('_', ' ', $t->ticketable_type)),
                'department_name' => $t->department?->name,
                'created_at' => $t->created_at?->toDateString(),
                'age_days' => $t->created_at ? (int) $t->created_at->diffInDays(now()) : 0,
                'url' => '/tickets/'.$t->id,
            ]);
        }

        // Collect all ticketed incident IDs to exclude from incident queries
        $allTicketedIds = Ticket::query()->pluck('ticketable_id', 'ticketable_type')->groupBy(fn ($v, $k) => $k);

        // 2. Incidents without tickets (not ticketed at all)
        $incidentModels = [
            'cctv_request' => [CctvRequest::class, 'request_date'],
            'violation' => [Violation::class, 'violation_date'],
            'accident' => [Accident::class, 'accident_date'],
            'apprehension' => [Apprehension::class, 'apprehension_date'],
            'waste_disposal' => [WasteDisposal::class, 'incident_date'],
            'electrical_incident' => [ElectricalIncident::class, 'incident_date'],
        ];

        foreach ($incidentModels as $morphType => [$modelClass, $dateColumn]) {
            $ticketedIds = $allTicketedIds->get($morphType)?->values()->all() ?? [];

            $query = $modelClass::query()
                ->when(count($ticketedIds) > 0, fn (Builder $q) => $q->whereNotIn('id', $ticketedIds))
                ->whereYear($dateColumn, $filters['year'])
                ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth($dateColumn, $m))
                ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
                ->oldest($dateColumn);

            foreach ($query->get() as $incident) {
                $dateValue = $incident->{$dateColumn};
                $items->push([
                    'id' => $incident->id,
                    'kind' => 'incident',
                    'reference' => $incident->doc_number,
                    'status' => 'no_ticket',
                    'incident_type_label' => self::INCIDENT_TYPE_LABELS[$morphType] ?? $morphType,
                    'department_name' => null,
                    'created_at' => $dateValue instanceof \Carbon\Carbon ? $dateValue->toDateString() : $dateValue,
                    'age_days' => $dateValue instanceof \Carbon\Carbon ? (int) $dateValue->diffInDays(now()) : 0,
                    'url' => null,
                ]);
            }
        }

        // 3. Incidents with pending status (that DO have tickets but are still pending)
        // CctvRequests with result=PENDING
        $pendingCctv = CctvRequest::query()
            ->whereIn('id', Ticket::where('ticketable_type', 'cctv_request')->pluck('ticketable_id'))
            ->where('result', \App\Enums\CctvRequestResult::Pending)
            ->whereYear('request_date', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('request_date', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->oldest('request_date')
            ->get();

        foreach ($pendingCctv as $incident) {
            // Skip if already shown as an unresolved ticket
            if ($tickets->contains(fn ($t) => $t->ticketable_type === 'cctv_request' && $t->ticketable_id === $incident->id)) {
                continue;
            }

            $items->push([
                'id' => $incident->id,
                'kind' => 'incident',
                'reference' => $incident->doc_number,
                'status' => 'pending_result',
                'incident_type_label' => 'CCTV Request',
                'department_name' => null,
                'created_at' => $incident->request_date instanceof \Carbon\Carbon ? $incident->request_date->toDateString() : $incident->request_date,
                'age_days' => $incident->request_date instanceof \Carbon\Carbon ? (int) $incident->request_date->diffInDays(now()) : 0,
                'url' => null,
            ]);
        }

        // Violations with outcome=Pending or Unresolved
        $pendingViolations = Violation::query()
            ->whereIn('id', Ticket::where('ticketable_type', 'violation')->pluck('ticketable_id'))
            ->whereIn('outcome', [\App\Enums\ViolationOutcome::Pending, \App\Enums\ViolationOutcome::Unresolved])
            ->whereYear('violation_date', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('violation_date', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->oldest('violation_date')
            ->get();

        foreach ($pendingViolations as $incident) {
            if ($tickets->contains(fn ($t) => $t->ticketable_type === 'violation' && $t->ticketable_id === $incident->id)) {
                continue;
            }

            $items->push([
                'id' => $incident->id,
                'kind' => 'incident',
                'reference' => $incident->doc_number,
                'status' => 'pending_result',
                'incident_type_label' => 'Violation',
                'department_name' => null,
                'created_at' => $incident->violation_date instanceof \Carbon\Carbon ? $incident->violation_date->toDateString() : $incident->violation_date,
                'age_days' => $incident->violation_date instanceof \Carbon\Carbon ? (int) $incident->violation_date->diffInDays(now()) : 0,
                'url' => null,
            ]);
        }

        return $items->sortByDesc('age_days')->values()->take(30);
    }

    /**
     * Apply year, month, and barangay filters to a ticket query.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     */
    private function applyTicketDateFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->whereYear('tickets.created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('tickets.created_at', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph('ticketable', '*', fn (Builder $q) => $q->where('barangay_id', $id))
            );
    }

    /**
     * Map log_name to human-readable module display name.
     */
    private function mapLogNameToModule(string $logName): string
    {
        return match ($logName) {
            'cctv_request' => 'CCTV Request',
            'violation' => 'Violation',
            'apprehension' => 'Apprehension',
            'accident' => 'Accident',
            'waste_disposal' => 'Waste Disposal',
            'electrical_incident' => 'Electrical Incident',
            default => $logName,
        };
    }
}
