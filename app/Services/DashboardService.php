<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Barangay;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class DashboardService
{
    /**
     * Apply year, month, barangay, and incident type/category filters to a query on the incidents table.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     */
    private function applyIncidentFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->whereYear('date', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('date', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->when($filters['incident_type_id'] ?? null, fn (Builder $q, int $id) => $q->where('incident_type_id', $id))
            ->when($filters['incident_category_id'] ?? null, fn (Builder $q, int $catId) => $q->whereHas(
                'incidentType',
                fn (Builder $q) => $q->where('incident_category_id', $catId)
            ));
    }

    /**
     * Get type counts with trend comparison.
     *
     * Returns array of per-type count objects plus a total row.
     * Trend = current month count - previous month count.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     * @return list<array{id: int, name: string, icon: string, color: string, count: int, trend: int}>
     */
    public function getTypeCounts(array $filters): array
    {
        $types = IncidentType::query()->active()->ordered()
            ->with('category:id,name,icon,color')
            ->get();

        $currentCounts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count')
            ->whereYear('date', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('date', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->when($filters['incident_type_id'] ?? null, fn (Builder $q, int $id) => $q->where('incident_type_id', $id))
            ->when($filters['incident_category_id'] ?? null, fn (Builder $q, int $catId) => $q->whereHas(
                'incidentType',
                fn (Builder $q) => $q->where('incident_category_id', $catId)
            ))
            ->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        $currentMonth = $filters['month'] ?? now()->month;
        $previousMonth = $currentMonth === 1 ? 12 : $currentMonth - 1;
        $previousYear = $currentMonth === 1 ? $filters['year'] - 1 : $filters['year'];

        $previousCounts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count')
            ->whereYear('date', $previousYear)
            ->whereMonth('date', $previousMonth)
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->when($filters['incident_type_id'] ?? null, fn (Builder $q, int $id) => $q->where('incident_type_id', $id))
            ->when($filters['incident_category_id'] ?? null, fn (Builder $q, int $catId) => $q->whereHas(
                'incidentType',
                fn (Builder $q) => $q->where('incident_category_id', $catId)
            ))
            ->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        $currentMonthCounts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count')
            ->whereYear('date', $filters['year'])
            ->whereMonth('date', $currentMonth)
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->when($filters['incident_type_id'] ?? null, fn (Builder $q, int $id) => $q->where('incident_type_id', $id))
            ->when($filters['incident_category_id'] ?? null, fn (Builder $q, int $catId) => $q->whereHas(
                'incidentType',
                fn (Builder $q) => $q->where('incident_category_id', $catId)
            ))
            ->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        $totalCount = 0;
        $totalTrend = 0;

        $result = $types->map(function (IncidentType $type) use ($currentCounts, $currentMonthCounts, $previousCounts, &$totalCount, &$totalTrend) {
            $count = (int) $currentCounts->get($type->id, 0);
            $trend = (int) $currentMonthCounts->get($type->id, 0) - (int) $previousCounts->get($type->id, 0);
            $totalCount += $count;
            $totalTrend += $trend;

            return [
                'id' => $type->id,
                'name' => $type->name,
                'icon' => $type->icon,
                'color' => $type->category?->color ?? 'slate',
                'count' => $count,
                'trend' => $trend,
            ];
        })->all();

        $result[] = [
            'id' => 0,
            'name' => 'Total',
            'icon' => 'BarChart3',
            'color' => 'slate',
            'count' => $totalCount,
            'trend' => $totalTrend,
        ];

        return $result;
    }

    /**
     * Get monthly incident counts grouped by type for stacked bar chart.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     * @return list<array{month: string, counts_by_type: array<int, int>}>
     */
    public function getMonthlyTrend(array $filters): array
    {
        $monthExpr = $this->monthExpression('date');

        $query = Incident::query()
            ->selectRaw("{$monthExpr} as month, incident_type_id, COUNT(*) as count")
            ->whereYear('date', $filters['year'])
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
            ->when($filters['incident_type_id'] ?? null, fn (Builder $q, int $id) => $q->where('incident_type_id', $id))
            ->when($filters['incident_category_id'] ?? null, fn (Builder $q, int $catId) => $q->whereHas(
                'incidentType',
                fn (Builder $q) => $q->where('incident_category_id', $catId)
            ))
            ->groupBy(['month', 'incident_type_id'])
            ->get();

        $monthNames = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        $grouped = $query->groupBy('month');

        return collect(range(1, 12))->map(function (int $m) use ($grouped, $monthNames) {
            $monthData = $grouped->get($m, collect());
            $countsByType = [];

            foreach ($monthData as $row) {
                $countsByType[(int) $row->incident_type_id] = (int) $row->count;
            }

            return [
                'month' => $monthNames[$m],
                'counts_by_type' => (object) $countsByType,
            ];
        })->values()->all();
    }

    /**
     * Get incident counts grouped by type for horizontal bar chart.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     * @return list<array{label: string, count: int, color: string}>
     */
    public function getIncidentsByType(array $filters): array
    {
        $types = IncidentType::query()->active()->ordered()
            ->with('category:id,color')
            ->get();

        $counts = Incident::query()
            ->selectRaw('incident_type_id, COUNT(*) as count');

        $this->applyIncidentFilters($counts, $filters);

        $counts = $counts->groupBy('incident_type_id')
            ->pluck('count', 'incident_type_id');

        return $types->map(fn (IncidentType $type) => [
            'label' => $type->name,
            'count' => (int) $counts->get($type->id, 0),
            'color' => $type->category?->color ?? 'slate',
        ])->all();
    }

    /**
     * Get barangay breakdown with total incidents and top-3 type breakdown.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     */
    public function getBarangayBreakdown(array $filters): Collection
    {
        $barangays = Barangay::query()
            ->where('is_active', true)
            ->withCount([
                'incidents' => fn (Builder $q) => $this->applyIncidentFilters($q, $filters),
            ])
            ->orderBy('name')
            ->get();

        // Get per-barangay, per-type breakdown
        $breakdownQuery = Incident::query()
            ->selectRaw('barangay_id, incident_type_id, COUNT(*) as count');
        $this->applyIncidentFilters($breakdownQuery, $filters);
        $breakdown = $breakdownQuery
            ->groupBy(['barangay_id', 'incident_type_id'])
            ->get()
            ->groupBy('barangay_id');

        $typeNames = IncidentType::query()->active()->pluck('name', 'id');

        return $barangays->map(function (Barangay $barangay) use ($breakdown, $typeNames) {
            $typeBreakdown = $breakdown->get($barangay->id, collect())
                ->sortByDesc('count')
                ->take(3)
                ->map(fn ($row) => [
                    'name' => $typeNames->get($row->incident_type_id, 'Unknown'),
                    'count' => (int) $row->count,
                ])
                ->values()
                ->all();

            return [
                'id' => $barangay->id,
                'name' => $barangay->name,
                'total' => $barangay->incidents_count,
                'type_breakdown' => $typeBreakdown,
            ];
        });
    }

    /**
     * Get operator performance with incident counts and last active.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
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
                'incidents' => fn (Builder $q) => $this->applyIncidentFilters($q, $filters),
            ])
            ->get()
            ->map(function (Operator $operator) use ($lastActiveMap) {
                return [
                    'id' => $operator->id,
                    'name' => $operator->name,
                    'total' => $operator->incidents_count,
                    'last_active' => $lastActiveMap->get($operator->user?->id),
                ];
            })
            ->filter(fn (array $row) => $row['total'] > 0 || $row['last_active'] !== null)
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Get last 20 activity feed items from the unified incident log.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     */
    public function getRecentActivity(array $filters): Collection
    {
        $activities = Activity::query()
            ->with(['causer', 'subject'])
            ->where('log_name', 'incident')
            ->whereYear('created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('created_at', $m))
            ->latest()
            ->limit(20)
            ->get();

        // Pre-load incident types for the activity subjects
        $incidentIds = $activities->pluck('subject_id')->filter()->unique();
        $incidentTypes = Incident::query()
            ->whereIn('id', $incidentIds)
            ->with('incidentType.category:id,color')
            ->get()
            ->keyBy('id');

        return $activities->map(function (Activity $a) use ($incidentTypes) {
            $incident = $incidentTypes->get($a->subject_id);
            $type = $incident?->incidentType;

            return [
                'id' => $a->id,
                'event' => $a->event,
                'description' => $a->description,
                'causer_name' => $a->causer?->name ?? 'System',
                'created_at' => $a->created_at->toISOString(),
                'type_name' => $type?->name ?? 'Unknown',
                'type_color' => $type?->category?->color ?? 'slate',
                'type_slug' => $type?->slug ?? '',
            ];
        });
    }

    /**
     * Get items needing resolution: unresolved tickets + unticketed incidents.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     */
    public function getNeedsResolution(array $filters): Collection
    {
        $items = collect();

        // 1. Unresolved tickets
        $tickets = Ticket::query()
            ->with(['department:id,name', 'ticketable.incidentType'])
            ->whereIn('status', [TicketStatus::Open, TicketStatus::Assigned, TicketStatus::InProgress])
            ->whereYear('created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('created_at', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph(
                'ticketable',
                [Incident::class],
                fn (Builder $q) => $q->where('barangay_id', $id)
            ))
            ->oldest('created_at')
            ->get();

        foreach ($tickets as $t) {
            $items->push([
                'id' => $t->id,
                'kind' => 'ticket',
                'reference' => $t->tracking_number,
                'status' => $t->status->value,
                'incident_type_label' => $t->ticketable?->incidentType?->name
                    ?? ucwords(str_replace('_', ' ', $t->ticketable_type)),
                'department_name' => $t->department?->name,
                'created_at' => $t->created_at?->toDateString(),
                'age_days' => $t->created_at ? (int) $t->created_at->diffInDays(now()) : 0,
                'url' => '/tickets/'.$t->id,
            ]);
        }

        // 2. Incidents without tickets
        $allTicketedIds = Ticket::query()
            ->where('ticketable_type', 'incident')
            ->pluck('ticketable_id')
            ->all();

        $incidentsQuery = Incident::query()
            ->with('incidentType')
            ->when(count($allTicketedIds) > 0, fn (Builder $q) => $q->whereNotIn('id', $allTicketedIds));
        $this->applyIncidentFilters($incidentsQuery, $filters);
        $incidentsQuery->oldest('date');

        foreach ($incidentsQuery->get() as $incident) {
            $items->push([
                'id' => $incident->id,
                'kind' => 'incident',
                'reference' => $incident->doc_number,
                'status' => 'no_ticket',
                'incident_type_label' => $incident->incidentType?->name ?? 'Unknown',
                'department_name' => null,
                'created_at' => $incident->date?->toDateString(),
                'age_days' => $incident->date ? (int) $incident->date->diffInDays(now()) : 0,
                'url' => null,
            ]);
        }

        return $items->sortByDesc('age_days')->values();
    }

    /**
     * Get distinct years from the incidents table.
     *
     * @return list<int>
     */
    public function getAvailableYears(): array
    {
        $yearExpr = $this->yearExpression('date');

        $years = Incident::query()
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
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     * @return array{open: int, assigned: int, in_progress: int, avg_resolution_hours: float}
     */
    public function getTicketSummary(array $filters): array
    {
        $baseQuery = Ticket::query()
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph(
                'ticketable',
                '*',
                fn (Builder $q) => $q->where('barangay_id', $id)
            ))
            ->whereYear('created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('created_at', $m));

        $open = (clone $baseQuery)->where('status', TicketStatus::Open)->count();
        $assigned = (clone $baseQuery)->where('status', TicketStatus::Assigned)->count();
        $inProgress = (clone $baseQuery)->where('status', TicketStatus::InProgress)->count();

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
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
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
                    ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph(
                        'ticketable',
                        '*',
                        fn (Builder $q) => $q->where('barangay_id', $id)
                    ))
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
     * Apply year, month, and barangay filters to a ticket query.
     *
     * @param  array{year: int, month: ?int, barangay_id: ?int, incident_type_id: ?int, incident_category_id: ?int}  $filters
     */
    private function applyTicketDateFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->whereYear('tickets.created_at', $filters['year'])
            ->when($filters['month'] ?? null, fn (Builder $q, int $m) => $q->whereMonth('tickets.created_at', $m))
            ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->whereHasMorph(
                'ticketable',
                '*',
                fn (Builder $q) => $q->where('barangay_id', $id)
            ));
    }
}
