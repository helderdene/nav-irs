# Phase 7: Apprehensions & Accidents - Research

**Researched:** 2026-03-08
**Domain:** Laravel/Inertia index pages -- controller, filters, sorting, pagination, edit/view modals, Excel export
**Confidence:** HIGH

## Summary

Phase 7 builds two independent module index pages (Apprehensions and Accidents) following the exact pattern established in Phase 6 (Traffic Violations). The core domain is already fully understood -- models, factories, enums, migrations, media collections, and sidebar links all exist from Phases 1 and 5. The remaining work is purely index-page scaffolding: controllers with paginated filtered queries, update form requests, policies, Excel export classes, Vue index pages with DataTable/FilterBar/modals, and TypeScript types.

This is a replication phase with no new architectural patterns to discover. Every artifact needed has a direct analog in the ViolationController + violations/Index.vue codebase. The key differences are: (1) no tabs (each module is a separate page), (2) Apprehensions share the same 21 violation types and 12 vehicle types as Violations, (3) Accidents use AccidentPartyType enum with StatusBadge color variants, and (4) each module has its own filter set and export.

**Primary recommendation:** Replicate ViolationController/Index.vue pattern twice -- once for ApprehensionController + apprehensions/Index.vue, once for AccidentController + accidents/Index.vue. Add three new StatusBadge CVA variants for party types. No new packages, no new patterns.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Two separate pages: `/apprehensions` and `/accidents` (not tabbed -- they're distinct incident types unlike With/Without OVR violations)
- Each page has its own sidebar link with individual badge count (flat links, no parent grouping)
- Row clicks do NOT open view modal -- only eye icon does (consistent with Phase 4/6)
- Photo labels: "Scene Photo" and "OVR Photo" (consistent with unified form labels, not model collection names)
- Apprehension table columns: Doc #, Date, Violation Type, Vehicle Type, Plate #, CTPMO Officer, OVR #, Operator, Actions
- Location, time, and notes visible in view modal only (not in table) for apprehensions
- Sortable apprehension columns: Doc #, Date, Violation Type, Vehicle Type, Plate #, OVR #
- Not sortable: CTPMO Officer, Operator, Actions
- Accident table columns: Doc #, Date, Party Type (StatusBadge), Vehicles Involved, Location, Barangay, Operator, Actions
- Party Type renders as StatusBadge with color coding: Individual (blue), Pedestrian (orange), Passenger (purple)
- Time, OVR #, and notes visible in view modal only for accidents
- Sortable accident columns: Doc #, Date, Party Type
- Not sortable: Vehicles Involved, Location, Barangay, Operator, Actions
- Apprehension filters: Date From, Date To, Violation Type dropdown, Barangay dropdown
- Accident filters: Date From, Date To, Barangay dropdown, Party Type dropdown
- Apprehension export: `Apprehensions_YYYY-MM-DD.xlsx` -- exports filtered data, columns match table
- Accident export: `Accidents_YYYY-MM-DD.xlsx` -- exports filtered data, columns match table
- Uses Maatwebsite/Excel (already installed from Phase 4)
- Edit modal -- Apprehensions: All fields editable except doc_number (read-only). Editable: violation_type, vehicle_type, plate_number, ctpmo_name, ovr_number, apprehension_date, time, location, barangay, operator, notes. Photos: add-only. 2-column grid layout.
- Edit modal -- Accidents: All fields editable except doc_number (read-only). Editable: party_type, vehicles_involved, accident_date, time, location, barangay, operator, ovr_number, notes. Photos: add-only. 2-column grid layout.
- View modals: All fields from the model, 2-column key-value layout, inline photo thumbnails (120-150px) with lightbox on click, edit button at bottom.
- 21 violation types for apprehension filter dropdown (same list as Violations model)
- 12 vehicle types (same list as Violations model)
- Party type options: Individual, Pedestrian, Passenger

### Claude's Discretion
- Edit modal field ordering within the 2-column grid
- StatusBadge color choices for party type variants (blue/orange/purple suggested but flexible)
- Loading/empty states
- Flash message text for edit/export actions
- Pagination default (25 rows per Phase 4/6 pattern)
- Photo lightbox implementation details
- View modal field ordering

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| APPR-01 | Operator can log apprehension with doc number format MMDDYY-####-R | Creation already handled by Phase 5 unified form. Index page displays doc_number. No new work needed beyond display. |
| APPR-02 | Operator can select violation type from dropdown | Creation handled by Phase 5. Index page shows violation_type column. Edit modal provides violation type dropdown with 21 types from Violation::VIOLATION_TYPES. |
| APPR-03 | Operator can enter plate number with auto-format | Creation handled by Phase 5. Edit modal provides plate_number field with `.toUpperCase()` formatting (same pattern as ApprehensionFields.vue). |
| APPR-04 | Operator can enter NV-series OVR number | Creation handled by Phase 5. Index page shows ovr_number column. Edit modal provides ovr_number text field. |
| APPR-05 | Operator can assign CTPMO name and CCTV operator | Creation handled by Phase 5. Index page shows ctpmo_name column. Edit modal provides ctpmo_name text field and operator_id select. |
| APPR-06 | Operator can upload apprehension photo and OVR photo | Creation handled by Phase 5. Edit modal supports add-only photo uploads to `apprehension_photo` and `ovr_photo` media collections. View modal shows thumbnails with lightbox. |
| APPR-07 | User can filter by date range, violation type, barangay | ApprehensionController.index accepts date_from, date_to, violation_type, barangay_id filters. Model gets scopeFiltered method. FilterBar configured with 4 filter configs. |
| APPR-08 | User can export filtered results to Excel | ApprehensionExport class using Maatwebsite/Excel with FromQuery+WithHeadings+WithMapping. Controller export method passes filters. |
| ACCD-01 | Operator can log accident with doc number format MMDDYY-####-MA | Creation already handled by Phase 5 unified form. Index page displays doc_number. No new work needed beyond display. |
| ACCD-02 | Operator can select party type: Individual / Pedestrian / Passenger | Creation handled by Phase 5. Index page shows party_type column as StatusBadge. Edit modal provides party_type dropdown. |
| ACCD-03 | Operator can record vehicles involved (free text) | Creation handled by Phase 5. Index page shows vehicles_involved column. Edit modal provides vehicles_involved text field. |
| ACCD-04 | Operator can upload photo and OVR photo | Creation handled by Phase 5. Edit modal supports add-only photo uploads to `photo` and `ovr_photo` media collections. View modal shows thumbnails with lightbox. |
| ACCD-05 | User can filter by date range, barangay, party type | AccidentController.index accepts date_from, date_to, barangay_id, party_type filters. Model gets scopeFiltered method. FilterBar configured with 4 filter configs. |
| ACCD-06 | User can export filtered results to Excel | AccidentExport class using Maatwebsite/Excel with FromQuery+WithHeadings+WithMapping. Controller export method passes filters. |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework | Project foundation |
| Inertia.js | v2 (server + client) | SPA bridge | Already used for all pages |
| Vue 3 | v3 | Frontend framework | Project standard |
| TanStack Table | (via DataTable.vue) | Table rendering | Already used in Phase 4/6 |
| Maatwebsite/Excel | (already installed) | Excel export | Already used in Phase 4/6 |
| Spatie MediaLibrary | (already installed) | Photo storage | Already used for all media |
| Wayfinder | v0 | Type-safe routes | Already used in all frontend |
| Tailwind CSS | v4 | Styling | Project standard |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| class-variance-authority | (installed) | StatusBadge variants | Adding party type color variants |
| @vueuse/core | (installed) | useDebounceFn | Already used in useTableFilters |
| lucide-vue-next | (installed) | Icons (Eye, Pencil, Download) | Action buttons in table |

### Alternatives Considered
None -- this phase uses exclusively existing libraries.

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/
      ApprehensionController.php    # index, update, export
      AccidentController.php        # index, update, export
    Requests/
      Apprehension/
        UpdateApprehensionRequest.php
      Accident/
        UpdateAccidentRequest.php
  Exports/
    ApprehensionExport.php
    AccidentExport.php
  Policies/
    ApprehensionPolicy.php
    AccidentPolicy.php
resources/js/
  pages/modules/
    apprehensions/
      Index.vue
    accidents/
      Index.vue
  types/
    apprehension.ts
    accident.ts
```

### Pattern 1: Controller with Filtered Paginated Index
**What:** Controller that accepts filter/sort/pagination params, queries with eager loading, appends media URLs, returns Inertia response with filter options
**When to use:** Every module index page
**Example:**
```php
// Source: ViolationController.php (existing codebase)
public function index(Request $request): Response
{
    $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

    $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
        ? $request->input('sort')
        : 'apprehension_date';  // default sort column

    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
    $perPage = min((int) $request->input('per_page', 25), 100);

    $records = Apprehension::query()
        ->filtered($filters)
        ->with(['barangay', 'operator'])
        ->orderBy($sort, $direction)
        ->paginate($perPage)
        ->withQueryString();

    // Append media URLs via through()
    $records->through(function (Apprehension $a) {
        $a->scene_photo_url = $a->getFirstMediaUrl('apprehension_photo');
        $a->ovr_photo_url = $a->getFirstMediaUrl('ovr_photo');
        return $a;
    });

    return Inertia::render('modules/apprehensions/Index', [
        'apprehensions' => $records,
        'filters' => $filters,
        'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'violationTypes' => Violation::VIOLATION_TYPES,  // shared constant
        'vehicleTypes' => Violation::VEHICLE_TYPES,      // shared constant
    ]);
}
```

### Pattern 2: Model scopeFiltered for Query Reuse
**What:** Eloquent local scope that applies conditional where clauses from filter params, reused in both index and export queries
**When to use:** Every model with filterable index
**Example:**
```php
// Source: Violation model (existing codebase)
public function scopeFiltered(Builder $query, array $filters): Builder
{
    return $query
        ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('apprehension_date', '>=', $date))
        ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('apprehension_date', '<=', $date))
        ->when($filters['violation_type'] ?? null, fn (Builder $q, string $type) => $q->where('violation_type', $type))
        ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id));
}
```

### Pattern 3: Export Class with FromQuery
**What:** Maatwebsite Excel export using FromQuery+WithHeadings+WithMapping, receives filter array in constructor
**When to use:** Every module export
**Example:**
```php
// Source: ViolationWithOvrExport.php (existing codebase)
class ApprehensionExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(public array $filters = []) {}

    public function query(): Builder
    {
        return Apprehension::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('apprehension_date', 'desc');
    }

    public function headings(): array { /* column headers */ }
    public function map(mixed $row): array { /* row mapping */ }
}
```

### Pattern 4: Edit Modal with router.post + _method PUT
**What:** Inertia form submission using router.post with _method:'put' to support multipart file uploads (PUT doesn't support FormData natively)
**When to use:** Any edit that includes photo uploads
**Example:**
```typescript
// Source: violations/Index.vue (existing codebase)
function submitEdit(): void {
    if (!selectedRecord.value) return;
    router.post(
        update(selectedRecord.value.id).url,
        {
            _method: 'put',
            ...editForm.data(),
            apprehension_photo: editForm.apprehension_photo,
            ovr_photo: editForm.ovr_photo,
        },
        {
            preserveScroll: true,
            onSuccess: () => { showEditModal.value = false; },
        },
    );
}
```

### Pattern 5: StatusBadge CVA Variant Extension
**What:** Add new CVA variants to StatusBadge for party type display
**When to use:** Accident party type rendering in table column
**Example:**
```typescript
// Add to StatusBadge.vue variants
individual: 'bg-blue-100 text-blue-700',
pedestrian: 'bg-orange-100 text-orange-700',
passenger: 'bg-purple-100 text-purple-700',
```

### Anti-Patterns to Avoid
- **Sharing tabs between apprehensions and accidents:** They are separate pages with separate routes, not tabbed like violations with/without OVR.
- **Using Gate::define for update authorization:** Use policies (ApprehensionPolicy, AccidentPolicy) consistent with ViolationPolicy pattern.
- **Duplicating violation type arrays:** Apprehensions share `Violation::VIOLATION_TYPES` and `Violation::VEHICLE_TYPES` constants. Do not duplicate these lists.
- **Using DB::table for index queries:** Always use Eloquent Model::query() with relationships and scopes.
- **Forgetting _method:'put' for photo uploads:** PUT requests with files must use router.post + _method:'put' for FormData support.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Table pagination | Custom pagination | DataTablePagination + useTableFilters | Already handles URL sync, debounce, per-page |
| Filter bar | Custom filter inputs | FilterBar component with FilterConfig[] | Standard pattern from Phase 3 |
| Photo display | Custom image viewer | Dialog-based lightbox (Phase 6 pattern) | Simple, proven, no external library needed |
| Excel generation | CSV/manual formatting | Maatwebsite/Excel FromQuery | Handles large datasets, proper Excel format |
| Route type safety | String URLs | Wayfinder @/actions imports | TypeScript-safe route generation |
| Status badges | Custom styled spans | StatusBadge with CVA variants | Consistent design system |

**Key insight:** Every UI pattern needed in this phase is already built and proven in Phases 3-6. The entire phase is assembly of existing components with module-specific data.

## Common Pitfalls

### Pitfall 1: Media Collection Names vs Display Labels
**What goes wrong:** Using model media collection names ('apprehension_photo', 'ovr_photo', 'photo') as display labels in the UI
**Why it happens:** Collection names are technical identifiers, not user-facing text
**How to avoid:** Context specifies display labels: "Scene Photo" and "OVR Photo" for both modules. Map collection names to display labels in the Vue template.
**Warning signs:** Labels showing as 'apprehension_photo' or 'photo' in the UI

### Pitfall 2: Forgetting to Add scopeFiltered to Models
**What goes wrong:** Export class calls `->filtered($filters)` but model has no scopeFiltered method, causing runtime error
**Why it happens:** Models were created in Phase 1 without filter scopes (not needed until index pages)
**How to avoid:** Add `scopeFiltered` scope to both Apprehension and Accident models before building controllers or exports
**Warning signs:** "Method filtered not found" or "Call to undefined method" errors

### Pitfall 3: Accident vehicles_involved Column Type
**What goes wrong:** Treating vehicles_involved as an integer count when it is actually a TEXT column for free-text description
**Why it happens:** AccidentFactory uses `numberBetween(1, 5)` which is misleading. The migration defines it as `text('vehicles_involved')`.
**How to avoid:** Render as plain text in the table, not as a number. Example value: "2 Single Motor, MC vs Pedestrian"
**Warning signs:** Table showing "2" instead of descriptive text

### Pitfall 4: Missing Route Registration Before Test Writing
**What goes wrong:** Tests reference named routes (e.g., `route('apprehensions.index')`) that don't exist yet, causing test failures
**Why it happens:** Routes are currently `Route::inertia` placeholders (lines 31-32 in web.php), not controller routes
**How to avoid:** Register controller routes in web.php before running any tests
**Warning signs:** "Route [apprehensions.index] not defined" test errors

### Pitfall 5: Not Including Party Type Enum Validation
**What goes wrong:** Update endpoint accepts arbitrary party_type strings instead of validating against AccidentPartyType enum
**Why it happens:** Forgetting to use `Rule::in(array_column(AccidentPartyType::cases(), 'value'))` in form request
**How to avoid:** Use the AccidentPartyType enum in validation rule, consistent with how ViolationOutcome is used in UpdateViolationRequest
**Warning signs:** Invalid party_type values saved to database

### Pitfall 6: Sidebar Badge Count Keys
**What goes wrong:** Badge counts don't show for new modules
**Why it happens:** HandleInertiaRequests.php already provides `accidents` and `apprehensions` keys in moduleCounts. AppSidebar.vue badgeMap already maps 'Accidents' and 'Apprehensions' titles to these keys. No changes needed.
**How to avoid:** Verify existing badge wiring works -- do NOT modify HandleInertiaRequests or AppSidebar (they already support both modules)
**Warning signs:** Unnecessary modifications to HandleInertiaRequests.php

## Code Examples

### Controller Route Registration (replaces placeholder Route::inertia)
```php
// Source: routes/web.php -- replace lines 31-32
// Current placeholders to remove:
// Route::inertia('accidents', 'modules/ComingSoon', ['moduleName' => 'Vehicular / Emergency Accidents'])->name('accidents.index');
// Route::inertia('apprehensions', 'modules/ComingSoon', ['moduleName' => 'Formal Apprehensions'])->name('apprehensions.index');

// Replace with:
Route::get('apprehensions', [ApprehensionController::class, 'index'])->name('apprehensions.index');
Route::get('apprehensions/export', [ApprehensionController::class, 'export'])->name('apprehensions.export');
Route::put('apprehensions/{apprehension}', [ApprehensionController::class, 'update'])->name('apprehensions.update');

Route::get('accidents', [AccidentController::class, 'index'])->name('accidents.index');
Route::get('accidents/export', [AccidentController::class, 'export'])->name('accidents.export');
Route::put('accidents/{accident}', [AccidentController::class, 'update'])->name('accidents.update');
```

### TypeScript Type Definitions
```typescript
// types/apprehension.ts
export interface ApprehensionData {
    id: number;
    doc_number: string;
    apprehension_date: string;
    time: string | null;
    violation_type: string;
    vehicle_type: string | null;
    plate_number: string | null;
    ovr_number: string | null;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    ctpmo_name: string | null;
    notes: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
    scene_photo_url: string | null;
    ovr_photo_url: string | null;
}

// types/accident.ts
export interface AccidentData {
    id: number;
    doc_number: string;
    accident_date: string;
    time: string | null;
    party_type: 'Individual' | 'Pedestrian' | 'Passenger';
    vehicles_involved: string | null;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    ovr_number: string | null;
    notes: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
    scene_photo_url: string | null;
    ovr_photo_url: string | null;
}
```

### StatusBadge Party Type Variants Addition
```typescript
// Add to statusBadgeVariants in StatusBadge.vue
individual: 'bg-blue-100 text-blue-700',
pedestrian: 'bg-orange-100 text-orange-700',
passenger: 'bg-purple-100 text-purple-700',

// Add to dotColors
individual: 'bg-blue-600',
pedestrian: 'bg-orange-600',
passenger: 'bg-purple-600',
```

### Accident Party Type in Table Column
```typescript
// Column definition for party_type
{
    accessorKey: 'party_type',
    header: 'Party Type',
    enableSorting: true,
    cell: ({ row }) =>
        h(StatusBadge, {
            status: row.original.party_type.toLowerCase(),
        }),
},
```

### Policy Pattern (same as ViolationPolicy)
```php
// Source: ViolationPolicy.php (existing codebase)
class ApprehensionPolicy
{
    public function viewAny(User $user): bool { return true; }

    // Ownership enforcement deferred to Phase 11 (ADMN-06)
    public function update(User $user, Apprehension $apprehension): bool
    {
        if ($user->hasRole('admin')) { return true; }
        return true;
    }
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Route::inertia placeholders | Controller routes | Phase 7 | Routes now serve real data |
| No scopeFiltered on models | scopeFiltered added | Phase 7 | Enables filter + export queries |
| StatusBadge without party types | StatusBadge with individual/pedestrian/passenger | Phase 7 | Extends component for accidents |

**No deprecated patterns** -- all patterns used are current and proven in Phases 4-6.

## Open Questions

1. **Violation type list source for Apprehensions**
   - What we know: ApprehensionFields.vue defines its own local array, Violation model has VIOLATION_TYPES constant. The lists are nearly identical but ApprehensionFields uses "Disregarding Traffic Sign (DTS)" while Violation model uses "DTS".
   - What's unclear: Should apprehension filter use the ApprehensionFields list or Violation::VIOLATION_TYPES?
   - Recommendation: Use `Violation::VIOLATION_TYPES` as the single source of truth for the filter dropdown (matches stored data). The slightly different labels in ApprehensionFields.vue were for display only in the creation form.

2. **Apprehension photo URL attribute naming**
   - What we know: Model collection name is `apprehension_photo` but display label should be "Scene Photo". The URL attribute appended in controller through() must have a consistent name.
   - What's unclear: Whether to name the attribute `scene_photo_url` (matching display label) or `apprehension_photo_url` (matching collection name).
   - Recommendation: Use `scene_photo_url` for consistency with the user-facing label, matching how violations use `photo_before_url` (not the collection name).

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest 4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=ApprehensionTest` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| APPR-01 | Index displays apprehension records | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php -x` | Wave 0 |
| APPR-02 | Violation type shown in table, editable | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php -x` | Wave 0 |
| APPR-03 | Plate number editable with auto-format | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php -x` | Wave 0 |
| APPR-04 | OVR number shown in table, editable | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php -x` | Wave 0 |
| APPR-05 | CTPMO name shown, operator assignable | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php -x` | Wave 0 |
| APPR-06 | Photos uploadable in edit modal | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php -x` | Wave 0 |
| APPR-07 | Filter by date, violation type, barangay | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php -x` | Wave 0 |
| APPR-08 | Export filtered results to Excel | feature | `php artisan test --compact tests/Feature/ApprehensionExportTest.php -x` | Wave 0 |
| ACCD-01 | Index displays accident records | feature | `php artisan test --compact tests/Feature/AccidentTest.php -x` | Wave 0 |
| ACCD-02 | Party type shown as StatusBadge, editable | feature | `php artisan test --compact tests/Feature/AccidentTest.php -x` | Wave 0 |
| ACCD-03 | Vehicles involved shown in table, editable | feature | `php artisan test --compact tests/Feature/AccidentTest.php -x` | Wave 0 |
| ACCD-04 | Photos uploadable in edit modal | feature | `php artisan test --compact tests/Feature/AccidentTest.php -x` | Wave 0 |
| ACCD-05 | Filter by date, barangay, party type | feature | `php artisan test --compact tests/Feature/AccidentTest.php -x` | Wave 0 |
| ACCD-06 | Export filtered results to Excel | feature | `php artisan test --compact tests/Feature/AccidentExportTest.php -x` | Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact tests/Feature/ApprehensionTest.php tests/Feature/AccidentTest.php`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/ApprehensionTest.php` -- covers APPR-01 through APPR-07
- [ ] `tests/Feature/ApprehensionExportTest.php` -- covers APPR-08
- [ ] `tests/Feature/AccidentTest.php` -- covers ACCD-01 through ACCD-05
- [ ] `tests/Feature/AccidentExportTest.php` -- covers ACCD-06
- Framework install: Not needed -- Pest 4 already configured
- Factories: Already exist (`ApprehensionFactory.php`, `AccidentFactory.php`)

## Sources

### Primary (HIGH confidence)
- **Existing codebase** -- ViolationController.php, violations/Index.vue, ViolationWithOvrExport.php, UpdateViolationRequest.php, ViolationPolicy.php, ViolationTest.php, ViolationExportTest.php (direct analogs for every artifact in this phase)
- **Existing models** -- Apprehension.php, Accident.php with fillable, casts, media collections, relationships all defined
- **Existing factories** -- ApprehensionFactory.php, AccidentFactory.php ready for tests
- **Existing enums** -- AccidentPartyType.php with Individual/Pedestrian/Passenger
- **Existing migrations** -- create_apprehensions_table, create_accidents_table, add_unified_form_columns (time, notes, vehicle_type added)
- **Existing components** -- DataTable, DataTablePagination, FilterBar, StatusBadge, FormField, FormSelect, FormDateInput, FormTimeInput, FormTextarea, Dialog, useTableFilters
- **HandleInertiaRequests.php** -- moduleCounts already includes `accidents` and `apprehensions` counts
- **AppSidebar.vue** -- sidebar links and badge mappings already configured for both modules
- **routes/web.php** -- placeholder routes on lines 31-32 ready to replace

### Secondary (MEDIUM confidence)
- None needed -- all patterns are established in the existing codebase

### Tertiary (LOW confidence)
- None -- no external research required for this replication phase

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries already installed and proven in Phases 4-6
- Architecture: HIGH -- direct replication of ViolationController/Index.vue pattern
- Pitfalls: HIGH -- identified from actual codebase inspection (media collection names, vehicles_involved type, route placeholders)

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable -- internal codebase patterns, no external dependencies)
