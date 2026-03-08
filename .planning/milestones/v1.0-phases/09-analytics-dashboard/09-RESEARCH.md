# Phase 9: Analytics Dashboard - Research

**Researched:** 2026-03-08
**Domain:** Dashboard analytics with Chart.js charts, aggregated data tables, activity feed (Laravel + Inertia + Vue 3)
**Confidence:** HIGH

## Summary

Phase 9 builds a full analytics dashboard aggregating data from all 7 existing modules (CCTV Requests, Violations, Apprehensions, Accidents, Waste Disposals, Electrical Incidents) into summary cards, interactive charts, sortable tables, and an activity feed. The user has locked Chart.js + vue-chartjs as the charting library. The backend is a single `DashboardController` that aggregates counts across 6 Eloquent models and queries Spatie Activity Log for the feed, serving all data as Inertia props. The frontend replaces the existing placeholder `Dashboard.vue` with the full implementation.

All 6 module models already have `barangay_id` columns (indexed), date columns (indexed), and `operator_id` foreign keys. The Spatie Activity Log (`activity_log` table) already records all CRUD operations with `log_name`, `causer_id`, `subject_type`, `subject_id`, `event`, and `created_at` -- this powers the activity feed directly. The Barangay model already has `hasMany` relationships to all 6 modules.

**Primary recommendation:** Create a `DashboardService` to encapsulate all aggregation queries (keeps controller thin), install `chart.js` + `vue-chartjs`, and build the dashboard as a single Inertia page with child Vue components for each widget section.

<user_constraints>

## User Constraints (from CONTEXT.md)

### Locked Decisions
- Use Chart.js + vue-chartjs (install `chart.js` and `vue-chartjs` packages)
- Apply prototype color palette (navy, blue, green, red, orange) to Chart.js charts
- Let Chart.js handle layout/spacing/fonts -- no pixel-perfect prototype matching
- Monthly CCTV Requests chart (DASH-02): vertical bars (months on x-axis, count on y-axis)
- Result breakdown doughnut (DASH-03): three slices -- POSITIVE (blue), NEGATIVE (red), PENDING (yellow/orange) with legend counts
- Top 10 case types (DASH-04): horizontal bar chart
- Violations by type (DASH-05): bar chart (orientation at Claude's discretion)
- 7 summary cards total -- one per module plus one combined/total
- No separate "Positive Result Rate" card -- doughnut covers that
- Each card shows year-to-date count with trend indicator comparing to previous month
- Layout: 2 rows on desktop (4 + 3 or responsive grid wrapping)
- Card styling follows prototype: colored icon, large number, label, trend line
- Filter bar below page header, above summary cards
- Three dropdowns: Year, Month (optional, defaults "All Months"), Barangay (defaults "All")
- Instant Inertia reload on filter change (router.get, no Apply button)
- Filters affect ALL widgets
- Filter state persisted in URL query params
- Widget layout: Row 1 = cards, Row 2 = 70/30 charts, Row 3 = 50/50 violations+operators, Row 4 = 50/50 barangay+activity
- Barangay table: sortable, columns = Barangay + per-case-type counts + volume indicator
- Operator table: Name, Requests Handled, Total Incidents, Last Active -- sortable
- Activity feed: last 20 records, colored dots per module, operator name bold, relative timestamp, clickable to module index
- Page header: time-based greeting + user first name + today's date

### Claude's Discretion
- DashboardController query optimization strategy (single controller method vs service class)
- Chart.js configuration details (animations, tooltips format, legend positioning)
- Violations by type chart orientation (horizontal vs vertical)
- Summary card icon choices (Lucide icons)
- Activity feed item text format and module-to-color mapping
- Loading states / skeleton design while data loads
- Mobile responsive layout (stacking behavior)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope

</user_constraints>

<phase_requirements>

## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| DASH-01 | Dashboard displays summary cards with total counts per module for current month and year | Aggregate COUNT queries across 6 models filtered by year/month/barangay; trend = compare current month vs previous month |
| DASH-02 | Bar chart shows CCTV requests by month (full year trend) | CctvRequest grouped by MONTH(request_date) for selected year; vertical bar via vue-chartjs `Bar` component |
| DASH-03 | Doughnut chart shows result breakdown (POSITIVE vs NEGATIVE vs PENDING) | CctvRequest grouped by `result` enum; vue-chartjs `Doughnut` component with center text plugin |
| DASH-04 | Horizontal bar chart shows top 10 case types | CctvRequest grouped by `case_type`, ordered by count DESC, LIMIT 10; vue-chartjs `Bar` with `indexAxis: 'y'` |
| DASH-05 | Bar chart shows violations by type | Violation grouped by `violation_type`; vue-chartjs `Bar` component |
| DASH-06 | Sortable table shows incidents per barangay | Barangay query with withCount for each module relationship; TanStack Table with manual sorting |
| DASH-07 | Table shows requests handled per operator | Operator query with withCount for cctvRequests + violations; add `last_active` via latest activity log |
| DASH-08 | Activity feed shows last 20 records across all modules | Spatie Activity model query: `Activity::with('causer')->latest()->limit(20)` filtered by dashboard filters |
| DASH-09 | Dashboard filters by year, month, and barangay | Three select dropdowns using FilterBar pattern; Inertia router.get on change; all queries accept year/month/barangay params |

</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| chart.js | ^4.5.1 | Chart rendering engine | User-locked decision; tree-shakable, supports bar/doughnut/line |
| vue-chartjs | ^5.3.3 | Vue 3 wrapper for Chart.js | User-locked decision; provides reactive Vue components (Bar, Doughnut) |

### Supporting (Already Installed)
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| @tanstack/vue-table | ^8.21.3 | Sortable tables | Barangay and Operator tables (already used across project) |
| lucide-vue-next | ^0.468.0 | Icons for summary cards | Card icons, activity feed icons |
| @inertiajs/vue3 | ^2.3.7 | SPA navigation + data | Filter-driven page reloads via router.get |
| @vueuse/core | ^12.8.2 | Utility composables | useTimeAgo for activity feed relative timestamps |
| spatie/laravel-activitylog | (installed) | Activity feed data source | Already logging all CRUD across all modules |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| chart.js + vue-chartjs | ApexCharts / ECharts | User locked Chart.js; ecosystem-standard for Laravel/Vue projects |
| DashboardService class | Inline controller queries | Service class recommended -- controller would be 200+ lines without it |

**Installation:**
```bash
npm install chart.js vue-chartjs
```

## Architecture Patterns

### Recommended Project Structure
```
app/
├── Http/Controllers/
│   └── DashboardController.php       # Single index method, delegates to service
├── Services/
│   └── DashboardService.php          # All aggregation queries encapsulated here
resources/js/
├── pages/
│   └── Dashboard.vue                 # Main page (replaces existing placeholder)
├── components/
│   └── dashboard/                    # Dashboard-specific child components
│       ├── DashboardHeader.vue       # Greeting + date
│       ├── DashboardFilters.vue      # Year/Month/Barangay filter bar
│       ├── SummaryCards.vue           # 7 module count cards
│       ├── MonthlyRequestsChart.vue  # DASH-02 vertical bar
│       ├── ResultBreakdownChart.vue  # DASH-03 doughnut
│       ├── TopCaseTypesChart.vue     # DASH-04 horizontal bar
│       ├── ViolationsByTypeChart.vue # DASH-05 bar chart
│       ├── BarangayTable.vue         # DASH-06 sortable table
│       ├── OperatorTable.vue         # DASH-07 sortable table
│       └── ActivityFeed.vue          # DASH-08 recent activity list
├── types/
│   └── dashboard.ts                  # TypeScript interfaces for dashboard props
```

### Pattern 1: DashboardService for Query Aggregation
**What:** Encapsulate all dashboard aggregation queries in a dedicated service class
**When to use:** When a controller would have 200+ lines of query logic
**Example:**
```php
// app/Services/DashboardService.php
class DashboardService
{
    /**
     * @param  array{year: int, month: ?int, barangay_id: ?int}  $filters
     * @return array<string, int>
     */
    public function getModuleCounts(array $filters): array
    {
        $baseFilter = fn (Builder $q) => $q
            ->when($filters['barangay_id'] ?? null, fn ($q, $id) => $q->where('barangay_id', $id));

        return [
            'cctvRequests' => CctvRequest::query()
                ->whereYear('request_date', $filters['year'])
                ->when($filters['month'] ?? null, fn ($q, $m) => $q->whereMonth('request_date', $m))
                ->tap($baseFilter)
                ->count(),
            // ... repeat for each module with their specific date column
        ];
    }
}
```

### Pattern 2: Date Column Mapping Per Module
**What:** Each module uses a different date column name for date-based filtering
**When to use:** Every dashboard query that filters by year/month
**Critical reference:**
```
CctvRequest     -> request_date
Violation       -> violation_date
Apprehension    -> apprehension_date
Accident        -> accident_date
WasteDisposal   -> incident_date
ElectricalIncident -> incident_date
```

### Pattern 3: Chart.js Tree-Shaking Registration
**What:** Import and register only needed Chart.js components
**When to use:** In every chart component file
**Example:**
```typescript
// In each chart component
import { Bar } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);
```

### Pattern 4: Inertia Filter-Driven Dashboard
**What:** All dashboard data computed server-side, passed as Inertia props, filters trigger full page reload
**When to use:** Dashboard page -- consistent with all existing module index pages
**Example:**
```typescript
// Dashboard.vue filter handling
const { filters, hasActiveFilters, clearFilters } = useTableFilters(
    dashboard(), // Wayfinder route function
    props.filters,
);
```

### Pattern 5: Doughnut Chart with Center Text
**What:** Chart.js plugin to render percentage/label in doughnut center
**When to use:** DASH-03 result breakdown chart
**Example:**
```typescript
// Custom Chart.js plugin for center text
const centerTextPlugin = {
    id: 'centerText',
    beforeDraw(chart: ChartJS) {
        const { ctx, width, height } = chart;
        const meta = chart.getDatasetMeta(0);
        // Calculate percentage from data
        ctx.save();
        ctx.font = 'bold 24px Outfit';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('XX%', width / 2, height / 2);
        ctx.restore();
    },
};
```

### Anti-Patterns to Avoid
- **Inline queries in controller:** With 6 models x multiple aggregation types, the controller would be 300+ lines. Use DashboardService.
- **Client-side aggregation:** Do NOT pass raw records to Vue and aggregate in JavaScript. All counts/grouping happen server-side via SQL.
- **Separate API endpoints per widget:** All data for the dashboard should come as a single set of Inertia props. No AJAX/fetch calls from Vue components.
- **Using DB:: facade directly:** Follow project convention -- use `Model::query()` with Eloquent builder methods. Exception: very complex GROUP BY queries may use query builder.
- **Hardcoding date column names:** Map date columns per model to avoid bugs when filtering across modules.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Chart rendering | Custom SVG/Canvas charts | chart.js + vue-chartjs | User-locked; handles responsive resize, tooltips, animations, accessibility |
| Relative timestamps | Custom "X minutes ago" formatter | `useTimeAgo` from @vueuse/core | Already installed; handles i18n, edge cases, auto-updates |
| Sortable tables | Custom sort implementation | @tanstack/vue-table + DataTable component | Already built and used across 6 module index pages |
| Activity log query | Custom log table | Spatie Activity model | Already logging all CRUD operations; query with Eloquent |
| Time-based greeting | Complex timezone logic | Simple hour check: `Carbon::now()->hour` | Server-side, passed as prop; hour < 12 = morning, < 18 = afternoon, else evening |

**Key insight:** The dashboard is primarily a read-only aggregation layer. All data already exists in the 6 module tables and the activity_log table. The work is query composition and visualization, not data creation.

## Common Pitfalls

### Pitfall 1: N+1 Queries in Barangay/Operator Tables
**What goes wrong:** Loading 18 barangays and counting incidents per module per barangay creates 18 x 6 = 108 queries
**Why it happens:** Naive loop with `$barangay->cctvRequests()->count()` for each module
**How to avoid:** Use `withCount()` with conditional filtering: `Barangay::withCount(['cctvRequests' => fn($q) => $q->whereYear(...)])`
**Warning signs:** Slow page load, SQL query count > 50 in debug bar

### Pitfall 2: Different Date Column Names Across Models
**What goes wrong:** Using `whereYear('date', ...)` generically fails because each model has a unique date column
**Why it happens:** Inconsistent column naming (request_date, violation_date, accident_date, incident_date, apprehension_date)
**How to avoid:** Create a constant map in DashboardService: `['CctvRequest' => 'request_date', 'Violation' => 'violation_date', ...]`
**Warning signs:** Zero counts for some modules despite having data

### Pitfall 3: Chart.js Not Registering Components
**What goes wrong:** Chart renders as empty canvas or throws "X is not a registered scale/element"
**Why it happens:** Chart.js v4 is tree-shakable -- components must be explicitly registered
**How to avoid:** Register ALL needed components: CategoryScale, LinearScale, BarElement, ArcElement, Title, Tooltip, Legend. For doughnut also: ArcElement + DoughnutController
**Warning signs:** Console errors about unregistered scales or elements

### Pitfall 4: Filter State Loss on Page Navigation
**What goes wrong:** User filters dashboard, navigates away, comes back -- filters reset
**Why it happens:** Inertia replaces the page component state on navigation
**How to avoid:** Filters already persist in URL query params (project pattern). Use `router.get` with query params so URL is bookmarkable. On page load, read from `props.filters`.
**Warning signs:** URL doesn't update when filters change

### Pitfall 5: Month Filter Off-By-One
**What goes wrong:** January data shows for February, or month 0 vs month 1 mismatch
**Why it happens:** JavaScript months are 0-indexed, SQL/Carbon months are 1-indexed
**How to avoid:** Always use 1-indexed month values in filter params and SQL queries. Chart x-axis labels map month number to name client-side.
**Warning signs:** Chart bars shifted by one month

### Pitfall 6: Operator Performance "Last Active" Query
**What goes wrong:** Slow query joining operators with activity_log to find last activity timestamp
**Why it happens:** Activity log table can be large; naive subquery per operator
**How to avoid:** Use a single query: `Activity::select('causer_id', DB::raw('MAX(created_at) as last_active'))->groupBy('causer_id')` and join/map results
**Warning signs:** Dashboard page load > 3 seconds

### Pitfall 7: Activity Feed Subject Type Mismatch
**What goes wrong:** Activity feed shows "App\Models\CctvRequest" as raw class name instead of human-readable module name
**Why it happens:** Spatie stores fully-qualified class name in `subject_type`
**How to avoid:** Map class names to display names in DashboardService or in Vue: `{ 'App\\Models\\CctvRequest': 'CCTV Request', ... }`
**Warning signs:** Raw PHP class names visible in UI

## Code Examples

### Chart.js Bar Chart (Monthly CCTV Requests - DASH-02)
```typescript
<script setup lang="ts">
import { Bar } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

const props = defineProps<{
    monthlyData: number[]; // 12 values, one per month
}>();

const MONTH_LABELS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const chartData = {
    labels: MONTH_LABELS,
    datasets: [{
        label: 'CCTV Requests',
        data: props.monthlyData,
        backgroundColor: '#2563eb', // cctv-blue
        borderRadius: 4,
    }],
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
    },
    scales: {
        y: { beginAtZero: true, ticks: { stepSize: 1 } },
    },
};
</script>

<template>
    <div class="rounded-[10px] border bg-white p-4">
        <h3 class="mb-4 text-sm font-semibold">Monthly CCTV Requests</h3>
        <div class="h-[250px]">
            <Bar :data="chartData" :options="chartOptions" />
        </div>
    </div>
</template>
```

### Chart.js Doughnut (Result Breakdown - DASH-03)
```typescript
<script setup lang="ts">
import { Doughnut } from 'vue-chartjs';
import {
    Chart as ChartJS,
    ArcElement,
    Tooltip,
    Legend,
} from 'chart.js';

ChartJS.register(ArcElement, Tooltip, Legend);

const props = defineProps<{
    positive: number;
    negative: number;
    pending: number;
}>();

const chartData = {
    labels: ['Positive', 'Negative', 'Pending'],
    datasets: [{
        data: [props.positive, props.negative, props.pending],
        backgroundColor: ['#2563eb', '#dc2626', '#ea580c'], // blue, red, orange
        borderWidth: 0,
    }],
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
        legend: { position: 'right' as const },
    },
};
</script>

<template>
    <div class="rounded-[10px] border bg-white p-4">
        <h3 class="mb-4 text-sm font-semibold">Result Breakdown</h3>
        <div class="h-[200px]">
            <Doughnut :data="chartData" :options="chartOptions" />
        </div>
    </div>
</template>
```

### Chart.js Horizontal Bar (Top 10 Case Types - DASH-04)
```typescript
// Key config for horizontal bars:
const chartOptions = {
    indexAxis: 'y' as const, // This makes it horizontal
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
};
```

### DashboardService Aggregation Query Pattern
```php
// Monthly CCTV requests for bar chart (DASH-02)
public function getMonthlyRequestCounts(int $year, ?int $barangayId): array
{
    $query = CctvRequest::query()
        ->selectRaw('MONTH(request_date) as month, COUNT(*) as count')
        ->whereYear('request_date', $year)
        ->when($barangayId, fn ($q, $id) => $q->where('barangay_id', $id))
        ->groupByRaw('MONTH(request_date)')
        ->pluck('count', 'month');

    // Fill all 12 months (0 for months with no data)
    return collect(range(1, 12))->mapWithKeys(
        fn (int $m) => [$m => $query->get($m, 0)]
    )->values()->all();
}
```

### Barangay Incident Table with withCount (DASH-06)
```php
// Using withCount for efficient aggregation
public function getBarangayBreakdown(array $filters): Collection
{
    return Barangay::query()
        ->where('is_active', true)
        ->withCount([
            'cctvRequests' => fn ($q) => $this->applyDateFilter($q, 'request_date', $filters),
            'violations' => fn ($q) => $this->applyDateFilter($q, 'violation_date', $filters),
            'accidents' => fn ($q) => $this->applyDateFilter($q, 'accident_date', $filters),
            'apprehensions' => fn ($q) => $this->applyDateFilter($q, 'apprehension_date', $filters),
            'wasteDisposals' => fn ($q) => $this->applyDateFilter($q, 'incident_date', $filters),
            'electricalIncidents' => fn ($q) => $this->applyDateFilter($q, 'incident_date', $filters),
        ])
        ->orderBy('name')
        ->get();
}

private function applyDateFilter(Builder $query, string $dateColumn, array $filters): Builder
{
    return $query
        ->whereYear($dateColumn, $filters['year'])
        ->when($filters['month'] ?? null, fn ($q, $m) => $q->whereMonth($dateColumn, $m))
        ->when($filters['barangay_id'] ?? null, fn ($q, $id) => $q->where('barangay_id', $id));
}
```

### Activity Feed Query (DASH-08)
```php
// Spatie Activity model -- already installed and logging
public function getRecentActivity(array $filters): Collection
{
    return Activity::query()
        ->with('causer') // User who performed the action
        ->whereIn('log_name', [
            'cctv_request', 'violation', 'apprehension',
            'accident', 'waste_disposal', 'electrical_incident',
        ])
        ->when($filters['year'] ?? null, fn ($q, $y) => $q->whereYear('created_at', $y))
        ->when($filters['month'] ?? null, fn ($q, $m) => $q->whereMonth('created_at', $m))
        ->latest()
        ->limit(20)
        ->get()
        ->map(fn (Activity $a) => [
            'id' => $a->id,
            'module' => $this->mapLogNameToModule($a->log_name),
            'event' => $a->event, // 'created', 'updated', 'deleted'
            'description' => $a->description,
            'causer_name' => $a->causer?->name ?? 'System',
            'created_at' => $a->created_at->toISOString(),
            'subject_id' => $a->subject_id,
        ]);
}
```

### Trend Indicator Calculation
```php
// Summary card trend: current month count vs previous month count
public function getModuleCountsWithTrend(array $filters): array
{
    $currentMonth = $filters['month'] ?? now()->month;
    $previousMonth = $currentMonth === 1 ? 12 : $currentMonth - 1;
    $previousYear = $currentMonth === 1 ? $filters['year'] - 1 : $filters['year'];

    // Current period count
    $currentCount = CctvRequest::query()
        ->whereYear('request_date', $filters['year'])
        ->whereMonth('request_date', $currentMonth)
        ->count();

    // Previous period count
    $previousCount = CctvRequest::query()
        ->whereYear('request_date', $previousYear)
        ->whereMonth('request_date', $previousMonth)
        ->count();

    return [
        'count' => $currentCount,
        'trend' => $currentCount - $previousCount, // positive = up, negative = down
    ];
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Chart.js v3 global register | Chart.js v4 tree-shaking register | v4.0 (2023) | Must explicitly register each component |
| vue-chartjs v4 (Options API) | vue-chartjs v5 (Composition API + Chart.js v4) | v5.0 (2023) | Components work with `<script setup>`, reactive by default |
| Manual chart watchers | Built-in data/options watchers in vue-chartjs v4+ | v4.0 | Charts auto-update when props change |

**Deprecated/outdated:**
- vue-chartjs v3/v4 `mixins` API: replaced by direct component import in v5
- Chart.js `Chart.defaults.global`: use `Chart.defaults` in v4
- `vue-chart-3` package: alternative wrapper, but vue-chartjs is more maintained (1.2M weekly downloads vs 9K)

## Open Questions

1. **Barangay filter on activity feed**
   - What we know: Activity log stores `subject_type` and `subject_id` but not `barangay_id` directly
   - What's unclear: Whether to filter activity feed by barangay (requires joining through subject record) or skip barangay filter for activity feed only
   - Recommendation: Apply year/month filter to activity feed but skip barangay filter (would require complex polymorphic join). Document this as a known simplification.

2. **Operator table "Total Incidents" definition**
   - What we know: DASH-07 asks for "Total Incidents Logged" per operator
   - What's unclear: Does this count records where `operator_id` matches, or where `created_by` matches the operator's user?
   - Recommendation: Use `operator_id` (assigned operator) since that matches the data model across all modules

3. **Summary card trend when "All Months" selected**
   - What we know: Cards show trend "vs last month" but filter can be "All Months"
   - What's unclear: What to show for trend when viewing full year
   - Recommendation: When "All Months", show current month vs previous month (same as default). When specific month selected, compare that month vs its predecessor.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | phpunit.xml |
| Quick run command | `php artisan test --compact --filter=Dashboard` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| DASH-01 | Summary cards with module counts | feature | `php artisan test --compact --filter=DashboardTest` | Exists (basic auth tests only) |
| DASH-02 | Monthly CCTV requests bar chart data | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |
| DASH-03 | Result breakdown doughnut data | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |
| DASH-04 | Top 10 case types data | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |
| DASH-05 | Violations by type data | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |
| DASH-06 | Barangay incident table data | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |
| DASH-07 | Operator performance table data | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |
| DASH-08 | Activity feed last 20 records | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |
| DASH-09 | Filters by year, month, barangay | feature | `php artisan test --compact --filter=DashboardTest` | Needs expansion |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=Dashboard`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] Expand `tests/Feature/DashboardTest.php` -- currently only has 2 basic auth tests, needs full dashboard data verification tests
- [ ] No unit test for DashboardService -- create `tests/Feature/DashboardServiceTest.php` or inline in DashboardTest

## Sources

### Primary (HIGH confidence)
- Codebase analysis: all 6 module models (CctvRequest, Violation, Apprehension, Accident, WasteDisposal, ElectricalIncident) -- date columns, scopes, relationships verified
- Codebase analysis: Barangay model has `hasMany` relationships to all 6 modules -- confirmed
- Codebase analysis: Spatie Activity model structure -- `log_name`, `causer`, `subject_type`, `subject_id`, `event`, `created_at` confirmed
- Codebase analysis: HandleInertiaRequests middleware `moduleCounts` pattern -- aggregation approach validated
- Codebase analysis: useTableFilters composable + FilterBar component -- filter-driven reload pattern confirmed
- [vue-chartjs GitHub](https://github.com/apertureless/vue-chartjs) -- v5.3.3, supports Chart.js v4, Vue 3
- [Chart.js npm](https://www.npmjs.com/package/chart.js) -- v4.5.1
- [Spatie Activity Log docs](https://spatie.be/docs/laravel-activitylog/v4/introduction) -- querying activities across log names

### Secondary (MEDIUM confidence)
- [vue-chartjs guide](https://vue-chartjs.org/guide/) -- installation, reactive props, tree-shaking pattern
- Chart.js horizontal bar: `indexAxis: 'y'` option -- well-documented in Chart.js docs

### Tertiary (LOW confidence)
- Center text plugin for doughnut -- custom plugin pattern, needs testing in this specific setup

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - user locked chart.js + vue-chartjs; versions verified via npm
- Architecture: HIGH - follows established Inertia/controller/service patterns in codebase
- Pitfalls: HIGH - all based on concrete codebase analysis (date column names, model relationships, activity log structure)
- Chart.js configuration: MEDIUM - tree-shaking pattern verified, specific options like doughnut center text need implementation testing

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable libraries, locked decisions)
