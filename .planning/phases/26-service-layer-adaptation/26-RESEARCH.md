# Phase 26: Service Layer Adaptation - Research

**Researched:** 2026-03-18
**Domain:** Dashboard analytics, report exports, ticketing adaptation for unified Incident model
**Confidence:** HIGH

## Summary

Phase 26 replaces three hardcoded service layers (DashboardService, ReportService, TicketService) and their associated controllers, Vue components, and export classes to work with the unified `Incident` model and dynamic `IncidentType` system established in Phases 21-25. The scope is large but well-defined: every query currently hitting 6 legacy model tables must be rewritten to query the single `incidents` table grouped by `incident_type_id`, and every hardcoded `INCIDENT_TYPE_LABELS` dictionary must be replaced with database-driven lookups from `IncidentType`.

The frontend changes are substantial but follow established patterns: SummaryCards, charts, filters, report cards, and the enforcer dashboard all need to accept dynamic data from the backend rather than hardcoded configurations. The existing `DynamicIcon.vue`, static `colorClasses` maps, and `useTableFilters` composable provide reusable foundations.

**Primary recommendation:** Rewrite DashboardService and ReportService as single classes querying `Incident::query()->where('incident_type_id', ...)` with dynamic grouping. Replace all 7 per-module export classes with a single `DynamicIncidentExport` class that builds headings and mappings from `IncidentType.field_schema`. Adapt TicketService by removing `syncIncidentStatus()` body and replacing hardcoded morph type lookups. All Vue components get dynamic props from the backend -- avoid frontend hardcoding.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Dashboard summary cards: one per active incident type, dynamically rendered, with type name/icon/category color/count/trend
- Dashboard charts: replace 4 module-specific charts with 2 generic (monthly trend line + incidents by type bar chart); remove CCTV-specific Result Breakdown and Monthly CCTV Requests
- Dashboard tables: Barangay Breakdown with top 3 types per barangay; Operator Performance across all types
- Dashboard filters: add incident type and category filter dropdowns to existing date range + barangay
- Activity feed: query unified 'incident' log_name only, exclude legacy log names until Phase 27
- Enforcer dashboard: query unified Incident model filtered by types where enforcer role is in allowed_roles
- Unresolved tickets widget: keep current layout, only update label display to use dynamic IncidentType.name
- Report page: one card per active incident type + Monthly Accommodation and Annual Summary as aggregate reports
- Report export columns: shared columns + ALL non-photo custom fields from field_schema in sort_order
- Report export styling: reuse HasReportStyling trait, dynamic column headers/widths from field_schema
- Aggregate reports: Monthly Accommodation and Annual Summary with dynamic type rows/columns
- Report route: single parameterized `GET /reports/{incidentType:slug}/export` replacing 7 module-specific routes
- Data source: ONLY unified incidents table, old data invisible until Phase 27
- Old code removal: replace DashboardService and ReportService entirely, delete all 7 export classes and old route handlers
- Ticket creation on listings: button in view modal footer (not row action menu)
- Ticket status on listings: badge next to doc number + ticket section in view modal
- Ticket status sync: no custom_field sync, remove syncIncidentStatus() logic
- Ticket type references: replace all INCIDENT_TYPE_LABELS with dynamic IncidentType::query()

### Claude's Discretion
- DashboardService refactoring architecture (single service vs split by concern)
- Chart.js configuration for new generic charts
- Excel column width calculation strategy for dynamic fields
- PDF Blade template adaptation approach
- Exact filter UI component layout
- Test strategy and coverage scope
- Enforcer dashboard Vue component refactoring approach
- HasReportStyling trait adaptation for variable column counts

### Deferred Ideas (OUT OF SCOPE)
- Data migration from 7 legacy tables to unified incidents table -- Phase 27
- Old model/controller/component cleanup -- Phase 27
- Old activity log migration -- Phase 27
- Per-type custom report templates -- Future RPT-01
- Cross-type comparative reports -- Future RPT-02
- Configurable status field sync on ticket resolution -- future enhancement
- "All Incidents" combined view across types -- future enhancement
- Export column selection by user -- future enhancement
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| SVC-01 | Dashboard analytics work with unified incident model (summary cards, charts, activity feed) | DashboardService rewrite querying Incident model grouped by incident_type_id; dynamic Vue components receiving type arrays instead of hardcoded configs; filter additions for type/category |
| SVC-02 | Report exports generate dynamic columns from field schema for any incident type | Single DynamicIncidentExport class using IncidentType.field_schema for headings/mapping; parameterized route replacing 7 module routes; dynamic PDF Blade template; adapted HasReportStyling trait |
| SVC-03 | Ticketing system creates and tracks tickets for dynamically-created incident types | Replace INCIDENT_TYPE_LABELS with IncidentType::query(); remove syncIncidentStatus() hardcoded logic; add "Create Ticket" button to view modal; update morph type handling for Incident model |
</phase_requirements>

## Standard Stack

### Core (Already Installed)
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework | Project foundation |
| Inertia.js | v2 | Server-driven SPA | Project foundation |
| Vue 3 | v3 | Frontend framework | Project foundation |
| Maatwebsite Excel | installed | Excel export generation | Already used for all 7 exports + ticket export |
| Barryvdh DomPDF | installed | PDF report generation | Already used for all PDF reports |
| Chart.js + vue-chartjs | installed | Dashboard charts | Already used for 4 existing chart components |
| Spatie Activity Log | installed | Activity feed logging | Already configured on Incident model with log_name='incident' |
| Tailwind CSS | v4 | Styling | Project foundation with static colorClasses pattern |

### Supporting (Already Available)
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| @tanstack/vue-table | installed | Client-side data tables | Already used in UnresolvedTickets widget |
| lucide-vue-next | installed | Dynamic icons | DynamicIcon.vue resolves by name from database |

### No New Dependencies
This phase requires zero new packages. All functionality is achievable with existing installed libraries.

## Architecture Patterns

### Recommended Service Architecture

**Decision (Claude's Discretion): Single DashboardService class, rewritten.**

The existing DashboardService is 593 lines with 12 methods. The rewritten version will be smaller because all module-specific methods collapse into generic query patterns. Splitting into multiple services adds unnecessary indirection for a 14-operator system. Keep it as one class but organize methods by concern area:

```
app/Services/DashboardService.php  -- Rewritten (counts, charts, tables, activity, tickets)
app/Services/ReportService.php     -- Rewritten (monthly/annual aggregate counts from Incident)
app/Exports/DynamicIncidentExport.php     -- NEW: replaces 7 module-specific exports
app/Exports/Reports/DynamicIncidentReportExport.php -- NEW: styled report variant
app/Exports/Reports/MonthlyAccommodationReportExport.php -- REWRITTEN to use Incident
app/Exports/Reports/AnnualSummaryReportExport.php -- REWRITTEN to use Incident
```

### DashboardService Query Pattern

All module-count queries collapse into a single query on the `incidents` table:

```php
// OLD: 6 separate model queries
$modules = ['cctvRequests' => [CctvRequest::class, 'request_date'], ...];

// NEW: Single grouped query
$counts = Incident::query()
    ->selectRaw('incident_type_id, COUNT(*) as count')
    ->whereYear('date', $filters['year'])
    ->when($filters['month'] ?? null, fn ($q, $m) => $q->whereMonth('date', $m))
    ->when($filters['barangay_id'] ?? null, fn ($q, $id) => $q->where('barangay_id', $id))
    ->when($filters['incident_type_id'] ?? null, fn ($q, $id) => $q->where('incident_type_id', $id))
    ->when($filters['incident_category_id'] ?? null, fn ($q, $catId) => $q->whereHas(
        'incidentType', fn ($q) => $q->where('incident_category_id', $catId)
    ))
    ->groupBy('incident_type_id')
    ->pluck('count', 'incident_type_id');
```

### Dynamic Export Pattern

Replace 7 hardcoded export classes with one that reads field_schema:

```php
class DynamicIncidentReportExport implements FromQuery, WithHeadings, WithMapping, ...
{
    use HasReportStyling;

    public function __construct(
        public IncidentType $incidentType,
        public array $filters = [],
    ) {}

    public function headings(): array
    {
        $shared = ['Doc #', 'Date', 'Time', 'Location', 'Barangay', 'Operator', 'Notes'];
        $custom = collect($this->incidentType->field_schema)
            ->filter(fn ($f) => $f['type'] !== 'photo')
            ->sortBy('sort_order')
            ->pluck('label')
            ->all();
        return [...$shared, ...$custom];
    }

    public function map(mixed $row): array
    {
        $shared = [
            $row->doc_number,
            $row->date?->format('m/d/Y'),
            $row->time,
            $row->location,
            $row->barangay?->name,
            $row->operator?->name,
            $row->notes,
        ];
        $custom = collect($this->incidentType->field_schema)
            ->filter(fn ($f) => $f['type'] !== 'photo')
            ->sortBy('sort_order')
            ->map(fn ($f) => $this->formatFieldValue(
                $row->custom_fields[$f['key']] ?? null, $f['type']
            ))
            ->all();
        return [...$shared, ...$custom];
    }
}
```

### Dynamic Column Width Strategy (Claude's Discretion)

For dynamically generated export columns, use a hybrid approach:
1. Shared columns get fixed widths (same as existing: Doc#=15, Date=12, Location=25, etc.)
2. Custom field columns use `ShouldAutoSize` (already in the interface list) as the primary strategy
3. Override `columnWidths()` only for shared columns, let auto-size handle dynamic ones

This avoids complex width-estimation logic while maintaining good output quality.

### PDF Blade Template Approach (Claude's Discretion)

Create a single generic Blade template `resources/views/reports/dynamic-incident.blade.php` that:
1. Receives `$incidentType`, `$records`, `$fields` (non-photo field_schema entries)
2. Generates `<th>` headers from shared columns + field labels
3. Generates `<td>` cells from shared columns + `$record->custom_fields[$field['key']]`
4. Reuses existing `_header.blade.php` and `_footer.blade.php` partials

This replaces all 5 type-specific Blade templates (cctv-requests, violations, apprehensions, waste-disposal, electrical-incidents).

### Frontend Data Shape Changes

**Dashboard props -- before:**
```typescript
interface DashboardProps {
    dashboardCounts: ModuleCounts; // Hardcoded 7-key object
    monthlyRequests: number[];     // CCTV-only
    resultBreakdown: ResultBreakdown; // CCTV-only
    topCaseTypes: ChartDataPoint[];   // CCTV-only
    violationsByType: ChartDataPoint[]; // Violation-only
}
```

**Dashboard props -- after:**
```typescript
interface DashboardProps {
    typeCounts: TypeCount[];       // Dynamic array of {type_id, name, icon, color, count, trend}
    totalCount: { count: number; trend: number };
    monthlyTrend: MonthlyTrendData[]; // {month, counts_by_type: Record<number, number>}
    incidentsByType: ChartDataPoint[]; // {label, count, color}
    incidentTypes: TypeOption[];   // For filter dropdown
    incidentCategories: CategoryOption[]; // For filter dropdown
    // barangayBreakdown, operatorPerformance, recentActivity -- shapes change
}
```

### Enforcer Dashboard Approach (Claude's Discretion)

Rewrite the enforcer dashboard to:
1. Query `IncidentType::active()->where('allowed_roles', 'like', '%enforcer%')` for allowed types
2. For each allowed type, get today's count and total-this-year from `Incident` model
3. Recent activity from `Activity::where('log_name', 'incident')` filtered by allowed type IDs
4. Keep the simple card layout but render dynamically from type data instead of hardcoded violation+apprehension cards

### Anti-Patterns to Avoid
- **Building a second hardcoded map:** Do not create a new `DYNAMIC_TYPE_MAP` constant. Query IncidentType from database every time.
- **Dual code paths:** Do not keep old module-specific code "just in case." Clean break as specified in decisions.
- **Frontend type guessing:** Do not try to format custom field values in Vue. The backend should format values (checkbox->Yes/No, date->formatted) before sending to frontend for exports.
- **N+1 in dashboard:** Avoid querying Incident per type in a loop. Use grouped queries with `selectRaw('incident_type_id, COUNT(*)')`.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Excel exports with styling | Custom PhpSpreadsheet code | Maatwebsite Excel + HasReportStyling trait | Already proven pattern, handles formatting, drawings, events |
| PDF generation | HTML-to-PDF manually | Barryvdh DomPDF with Blade templates | Already in use, government-branded templates exist |
| Chart rendering | Custom SVG/canvas code | Chart.js via vue-chartjs | Already installed and configured in dashboard components |
| Icon rendering by name | Hardcoded icon component maps | DynamicIcon.vue with lucide-vue-next | Already resolves any Lucide icon name from database |
| Category color styling | Dynamic class generation | Static colorClasses maps (Phase 22 pattern) | Tailwind v4 JIT requires literal class strings |
| Filter state management | Custom filter logic | useTableFilters composable | Already handles debounced Inertia navigation |
| Activity logging | Custom log tables | Spatie Activity Log on Incident model | Already configured with log_name='incident' |

## Common Pitfalls

### Pitfall 1: Ticket Morph Type Mismatch
**What goes wrong:** The `Ticket.ticketable_type` column stores morph class names. Old tickets store `cctv_request`, `violation`, etc. New tickets from Incident model store `App\Models\Incident` (or whatever the morph map resolves to). Queries filtering `ticketable_type` will miss records if not handled.
**Why it happens:** The morph type changes when the source model changes.
**How to avoid:** For Phase 26, new tickets are created against `Incident` model only. Old tickets reference old models and are Phase 27 scope. Ensure `Ticket::query()` in dashboard widgets only queries tickets where `ticketable_type` points to `Incident` (or its morph alias). Register a morph alias: `Relation::morphMap(['incident' => Incident::class])`.
**Warning signs:** Dashboard showing zero tickets or duplicate tickets.

### Pitfall 2: N+1 Queries in Dynamic Dashboard
**What goes wrong:** Loading incident types and then querying counts per type in a loop creates N+1 query patterns.
**Why it happens:** Natural temptation when iterating dynamic types.
**How to avoid:** Use `selectRaw('incident_type_id, COUNT(*) as count') ... groupBy('incident_type_id')` for a single query, then map results to types in PHP.
**Warning signs:** Slow dashboard load, many repeated queries in debug bar.

### Pitfall 3: Tailwind JIT Class Purging
**What goes wrong:** Dynamically constructed Tailwind classes (like `bg-${color}-100`) get purged because JIT never sees the literal string.
**Why it happens:** Tailwind v4 JIT scans source files for class literals.
**How to avoid:** Use static `colorClasses` maps (established Phase 22 pattern): `const colorClasses: Record<string, { bg: string, text: string }> = { 'blue': { bg: 'bg-blue-100', text: 'text-blue-600' }, ... }`.
**Warning signs:** Missing background colors, plain text where colored badges should be.

### Pitfall 4: HasReportStyling Column Count Assumptions
**What goes wrong:** The `HasReportStyling` trait uses `$sheet->getHighestColumn()` for merge ranges and shading. Dynamic field counts change the column count per report type.
**Why it happens:** The trait was written for fixed-column exports.
**How to avoid:** The trait already uses `getHighestColumn()` dynamically -- it should work without modification. Test with types that have 2 fields and 15 fields to verify edge cases. The `columnWidths()` method needs to return widths only for shared columns and let auto-size handle the rest.
**Warning signs:** Misaligned headers, styling not reaching rightmost columns.

### Pitfall 5: Custom Field Value Formatting in Exports
**What goes wrong:** Raw JSON values appear in exports (e.g., `true` instead of `Yes`, `2025-06-15` instead of `06/15/2025`).
**Why it happens:** `custom_fields` is a JSON array with raw types.
**How to avoid:** Create a `formatFieldValue($value, $type)` helper that matches field type to formatting: checkbox->Yes/No, date->m/d/Y, dropdown->as-is, textarea->as-is, text->as-is, number->as-is.
**Warning signs:** Boolean values showing as 1/0 in Excel/PDF cells.

### Pitfall 6: Filter State Reset on Navigation
**What goes wrong:** Adding new filter parameters (incident_type_id, incident_category_id) to the dashboard may cause existing filter state to reset.
**Why it happens:** Inertia router.get() replaces all query params unless using mergeQuery or preserveState.
**How to avoid:** Use `preserveState: true` in the filter watch handler (already done in DashboardFilters.vue). Ensure new filters are included in the params object.
**Warning signs:** Selecting a type filter resets year/month/barangay filters.

### Pitfall 7: Enforcer Role Check on IncidentType
**What goes wrong:** Enforcer dashboard queries `allowed_roles` JSON column with SQL LIKE, which is fragile.
**Why it happens:** JSON array querying with LIKE can match partial strings.
**How to avoid:** Use `JSON_CONTAINS(allowed_roles, '"enforcer"')` for MySQL 8, or filter in PHP after loading types. At 14-operator scale, loading all active types and filtering in PHP is negligible.
**Warning signs:** Enforcer seeing types they shouldn't, or missing types they should see.

## Code Examples

### Dynamic Type Count Query (DashboardService)
```php
// Source: Based on existing getModuleCounts pattern, adapted for unified model
public function getTypeCounts(array $filters): array
{
    $types = IncidentType::query()->active()->ordered()
        ->with('category:id,name,icon,color')
        ->get();

    $currentCounts = Incident::query()
        ->selectRaw('incident_type_id, COUNT(*) as count')
        ->whereYear('date', $filters['year'])
        ->when($filters['month'] ?? null, fn ($q, $m) => $q->whereMonth('date', $m))
        ->when($filters['barangay_id'] ?? null, fn ($q, $id) => $q->where('barangay_id', $id))
        ->when($filters['incident_type_id'] ?? null, fn ($q, $id) => $q->where('incident_type_id', $id))
        ->groupBy('incident_type_id')
        ->pluck('count', 'incident_type_id');

    // Trend: current month vs previous month
    $currentMonth = $filters['month'] ?? now()->month;
    $previousMonth = $currentMonth === 1 ? 12 : $currentMonth - 1;
    $previousYear = $currentMonth === 1 ? $filters['year'] - 1 : $filters['year'];

    $previousCounts = Incident::query()
        ->selectRaw('incident_type_id, COUNT(*) as count')
        ->whereYear('date', $previousYear)
        ->whereMonth('date', $previousMonth)
        ->when($filters['barangay_id'] ?? null, fn ($q, $id) => $q->where('barangay_id', $id))
        ->groupBy('incident_type_id')
        ->pluck('count', 'incident_type_id');

    $currentMonthCounts = Incident::query()
        ->selectRaw('incident_type_id, COUNT(*) as count')
        ->whereYear('date', $filters['year'])
        ->whereMonth('date', $currentMonth)
        ->when($filters['barangay_id'] ?? null, fn ($q, $id) => $q->where('barangay_id', $id))
        ->groupBy('incident_type_id')
        ->pluck('count', 'incident_type_id');

    return $types->map(fn (IncidentType $type) => [
        'id' => $type->id,
        'name' => $type->name,
        'icon' => $type->icon,
        'color' => $type->category?->color ?? 'slate',
        'count' => (int) $currentCounts->get($type->id, 0),
        'trend' => (int) $currentMonthCounts->get($type->id, 0)
                 - (int) $previousCounts->get($type->id, 0),
    ])->all();
}
```

### Dynamic Report Card (Vue Frontend)
```vue
<!-- Reports page receives types from backend instead of hardcoded array -->
<script setup lang="ts">
interface IncidentTypeReport {
    id: number;
    name: string;
    slug: string;
    icon: string;
    category_color: string;
}
const props = defineProps<{
    incidentTypes: IncidentTypeReport[];
    barangays: { id: number; name: string }[];
}>();
</script>
<template>
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <ReportCard
            v-for="type in incidentTypes"
            :key="type.id"
            :report="{
                key: type.slug,
                name: type.name + ' Report',
                description: 'Export ' + type.name + ' incidents',
                routeUrl: '/reports/' + type.slug + '/export',
                filters: ['dateRange', 'barangay'],
            }"
            :barangays="barangays"
        />
        <!-- Aggregate report cards remain static -->
    </div>
</template>
```

### Ticket Label Replacement Pattern
```php
// OLD: Hardcoded dictionary
private const INCIDENT_TYPE_LABELS = [
    'cctv_request' => 'CCTV Request',
    'violation' => 'Violation',
    // ...
];
$label = self::INCIDENT_TYPE_LABELS[$ticket->ticketable_type] ?? $ticket->ticketable_type;

// NEW: Dynamic from relationship
$label = $ticket->ticketable?->incidentType?->name
    ?? ucwords(str_replace('_', ' ', $ticket->ticketable_type));
```

### Morph Map Registration
```php
// In AppServiceProvider::boot() or a dedicated provider
use Illuminate\Database\Eloquent\Relations\Relation;

Relation::enforceMorphMap([
    'incident' => \App\Models\Incident::class,
    // Keep old morph types for backward compat until Phase 27 migration
    'cctv_request' => \App\Models\CctvRequest::class,
    'violation' => \App\Models\Violation::class,
    // ...
]);
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| 6 separate model classes for incidents | Single Incident model with JSON custom_fields | Phase 21 (v3.0) | All queries collapse to one table |
| Hardcoded MODULES/LABELS constants | IncidentType + IncidentCategory database records | Phase 22 (v3.0) | Type names, icons, colors from DB |
| 7 module-specific export classes | Single dynamic export reading field_schema | Phase 26 (this phase) | Automatic support for new types |
| Per-module report routes | Single parameterized route with slug | Phase 26 (this phase) | Routes scale automatically |
| syncIncidentStatus() with model-specific logic | No sync -- ticket status IS resolution status | Phase 26 (this phase) | Removes coupling between ticket and incident fields |

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=testName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| SVC-01 | Dashboard returns dynamic type counts from unified incidents table | feature | `php artisan test --compact --filter=DynamicDashboardTest` | No -- Wave 0 |
| SVC-01 | Dashboard filters by type/category | feature | `php artisan test --compact --filter=DynamicDashboardTest` | No -- Wave 0 |
| SVC-01 | Dashboard charts return correct data shape | feature | `php artisan test --compact --filter=DynamicDashboardTest` | No -- Wave 0 |
| SVC-01 | Enforcer dashboard shows only allowed types | feature | `php artisan test --compact --filter=DynamicDashboardTest` | No -- Wave 0 |
| SVC-02 | Per-type Excel export generates correct headers from field_schema | feature | `php artisan test --compact --filter=DynamicReportExportTest` | No -- Wave 0 |
| SVC-02 | Per-type PDF export returns PDF content type | feature | `php artisan test --compact --filter=DynamicReportExportTest` | No -- Wave 0 |
| SVC-02 | Monthly Accommodation report uses dynamic types | feature | `php artisan test --compact --filter=DynamicReportExportTest` | No -- Wave 0 |
| SVC-02 | Annual Summary report uses dynamic types | feature | `php artisan test --compact --filter=DynamicReportExportTest` | No -- Wave 0 |
| SVC-02 | Report page returns dynamic type list | feature | `php artisan test --compact --filter=DynamicReportExportTest` | No -- Wave 0 |
| SVC-03 | Ticket creation for Incident model works | feature | `php artisan test --compact --filter=DynamicTicketTest` | No -- Wave 0 |
| SVC-03 | Ticket listing shows dynamic type labels | feature | `php artisan test --compact --filter=DynamicTicketTest` | No -- Wave 0 |
| SVC-03 | Ticket status transition no longer syncs incident fields | feature | `php artisan test --compact --filter=DynamicTicketTest` | No -- Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter={TestClass}`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before verification

### Wave 0 Gaps
- [ ] `tests/Feature/DynamicIncident/DynamicDashboardTest.php` -- covers SVC-01
- [ ] `tests/Feature/DynamicIncident/DynamicReportExportTest.php` -- covers SVC-02
- [ ] `tests/Feature/DynamicIncident/DynamicTicketTest.php` -- covers SVC-03
- [ ] Incident factory must support `incident_type_id` with field_schema-aware custom_fields -- check if already present from Phase 21

### Existing Tests to Update
The following existing test files test OLD hardcoded services and will break when the services are rewritten. They must be updated or replaced:
- `tests/Feature/DashboardTest.php` -- 15 tests referencing `dashboardCounts.cctvRequests`, `monthlyRequests`, `resultBreakdown`, etc.
- `tests/Feature/ReportExportTest.php` -- 17 tests hitting old `/reports/cctv-requests`, `/reports/violations`, etc. routes
- `tests/Feature/DashboardTicketTest.php` -- may reference old `INCIDENT_TYPE_LABELS` pattern

## Open Questions

1. **Morph map for old ticket records**
   - What we know: Old tickets reference `cctv_request`, `violation` as `ticketable_type`. New tickets will reference `incident`. Phase 27 migrates old tickets.
   - What's unclear: Should Phase 26 register both old and new morph aliases, or ignore old ticket morph resolution?
   - Recommendation: Register morph map with both old and new aliases. This prevents errors if old tickets are queried before Phase 27 migration. Zero cost, high safety.

2. **`getAvailableYears()` data source**
   - What we know: Currently queries `CctvRequest.request_date` for distinct years. With unified model, should query `Incident.date`.
   - What's unclear: Since Phase 27 hasn't migrated old data, the incidents table may have no historical data yet.
   - Recommendation: Query `Incident.date` for available years, with fallback to `[now()->year]` (same pattern as current). Pre-launch system means no historical data concern.

3. **Ticket filter on ticket listing page**
   - What we know: `TicketController::index()` filters by `ticketable_type` using old morph names. New incidents use `incident` morph type.
   - What's unclear: During transition, should the filter dropdown show both old and new type names?
   - Recommendation: Filter dropdown shows dynamic IncidentType names. The filter value maps to `incident_type_id` via a join on `ticketable` (Incident) model. Old morph types are Phase 27.

## Sources

### Primary (HIGH confidence)
- Direct codebase inspection: all files listed in canonical_refs section of CONTEXT.md
- `app/Services/DashboardService.php` -- 593 lines, complete understanding of all 12 methods
- `app/Services/ReportService.php` -- 146 lines, MODULES/MODULE_LABELS constants and 3 query methods
- `app/Services/TicketService.php` -- 147 lines, syncIncidentStatus() at lines 103-132
- `app/Exports/Reports/Concerns/HasReportStyling.php` -- 145 lines, verified uses getHighestColumn() dynamically
- `app/Models/Incident.php` -- confirmed: `date` column, `custom_fields` JSON cast, `scopeFiltered`, `tickets()` morphMany
- `app/Models/IncidentType.php` -- confirmed: `field_schema` array cast, `slug`, `icon`, `allowed_roles`, `scopeActive`
- `app/Models/IncidentCategory.php` -- confirmed: `color`, `icon`, `scopeWithActiveTypes`
- `app/Http/Controllers/IncidentListingController.php` -- already includes `ticket_info` in listing response
- All 7 existing Report export classes examined for pattern consistency
- All 8 Blade report templates examined
- All 13 dashboard Vue components examined

### Secondary (MEDIUM confidence)
- Maatwebsite Excel documentation -- trait interface compatibility verified against installed version
- Barryvdh DomPDF -- Blade template approach verified against existing usage patterns

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- zero new dependencies, all libraries already installed and in use
- Architecture: HIGH -- clear transformation patterns from hardcoded to dynamic, all source code examined
- Pitfalls: HIGH -- based on direct code analysis of existing patterns and identified edge cases
- Validation: HIGH -- existing test patterns well understood, clear mapping to new test requirements

**Research date:** 2026-03-18
**Valid until:** 2026-04-18 (stable -- no dependency changes expected)
