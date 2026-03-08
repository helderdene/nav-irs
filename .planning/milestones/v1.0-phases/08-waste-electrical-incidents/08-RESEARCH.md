# Phase 8: Waste & Electrical Incidents - Research

**Researched:** 2026-03-08
**Domain:** Laravel Inertia/Vue module pages -- index, edit, filter, export (2 modules)
**Confidence:** HIGH

## Summary

Phase 8 implements two independent index pages for Waste Disposals and Electrical Incidents. Both follow the identical controller + index page + export pattern established in Phases 6 and 7. The models, factories, migrations, media collections, and sidebar links already exist. Creation is handled by Phase 5's unified form. This phase only builds index (list/filter/sort/paginate), update (edit modal), and export functionality.

The key differentiator for Waste Disposals is the before/after photo comparison display and cleanup timestamp tracking with StatusBadge. Electrical Incidents is the simplest module in the entire system -- fewer fields, single photo, no special status column.

**Primary recommendation:** Clone Phase 7's Apprehension/Accident backend+frontend pattern verbatim. The only novel work is: (1) adding `scopeFiltered` to both models, (2) adding `cleaned`/`pending` StatusBadge variants, (3) creating a `FormDateTimeInput` wrapper component (or using native `datetime-local` input inline) for cleanup_at, and (4) implementing side-by-side before/after photo display in the waste disposal view modal.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Two separate pages: `/waste-disposals` and `/electrical-incidents` (not tabbed -- they're distinct incident types)
- Each page has its own flat sidebar link with individual badge count (no parent grouping)
- Row clicks do NOT open view modal -- only eye icon does (consistent with Phase 4/6/7)
- View (eye icon) and Edit (pencil icon) only -- no delete (deferred to Phase 11)
- Waste Disposals table columns: Doc #, Date, Location, Barangay, Action Taken (truncated), Cleanup (StatusBadge), Operator, Actions -- 8 columns
- Cleanup column renders as StatusBadge: "Cleaned" (green) if cleanup_at is set, "Pending" (orange) if null
- CENRO notes and photos visible in view modal only
- Sortable waste: Doc #, Date, Barangay, Cleanup
- Not sortable waste: Location, Action Taken, Operator, Actions
- Electrical Incidents table columns: Doc #, Date, Location, Barangay, Action Taken (truncated), Operator, Actions -- 7 columns
- Notes and photo visible in view modal only
- Sortable electrical: Doc #, Date, Barangay
- Not sortable electrical: Location, Action Taken, Operator, Actions
- Waste filters: Date From, Date To, Barangay dropdown, Cleanup Status dropdown (All / Cleaned / Pending)
- Electrical filters: Date From, Date To, Barangay dropdown
- Cleanup tracking via full datetime picker for cleanup_at in edit modal (not a quick-action button)
- CENRO notes: separate textarea in edit modal below Action Taken
- View modal: side-by-side photo comparison layout (Before and After thumbnails), responsive (md:flex-row on desktop, flex-col on mobile)
- Each thumbnail clickable for individual full-size lightbox (not gallery mode)
- Edit modal: shows existing before/after thumbnails with upload input below each
- Photos are add-only per COMP-04
- Waste edit fields: incident_date, time, location, barangay, operator, action_taken, cenro_notes, cleanup_at (datetime), notes + before/after photo uploads
- Electrical edit fields: incident_date, time, location, barangay, operator, action_taken, notes + photo upload
- Doc number read-only in both
- 2-column grid on desktop, 1-column on mobile (Phase 4/6/7 pattern)
- Waste export: `WasteDisposals_YYYY-MM-DD.xlsx` -- filtered data, columns match table
- Electrical export: `ElectricalIncidents_YYYY-MM-DD.xlsx` -- filtered data, columns match table
- Uses Maatwebsite/Excel (already installed)

### Claude's Discretion
- Edit modal field ordering within the 2-column grid
- Loading/empty states for each page
- Flash message text for edit/export actions
- Pagination default (25 rows per Phase 4+ pattern)
- Photo lightbox implementation details
- View modal field ordering
- Action Taken truncation length (~40 chars + ellipsis per Phase 6 pattern)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| WAST-01 | Operator can log waste disposal incident with ticket number (MMDDYY-####) | Creation handled by Phase 5 unified form. Index page displays doc_number. Edit modal shows it read-only. |
| WAST-02 | Operator can record location and assign barangay | Edit modal includes location (text) and barangay (select). Passed as Inertia props. |
| WAST-03 | Operator can upload before/after photos | Edit modal with photo_before/photo_after file inputs. Model media collections already defined. |
| WAST-04 | Operator can record action taken and CENRO coordination notes | Edit modal includes action_taken textarea and cenro_notes textarea. Both are fillable on WasteDisposal model. |
| WAST-05 | Operator can log cleanup timestamp (when garbage truck arrived) | Edit modal with datetime-local input for cleanup_at. Model casts cleanup_at as datetime. |
| WAST-06 | User can filter by date range, barangay | FilterBar with date_from, date_to, barangay_id, cleanup_status. scopeFiltered needs to be added to model. |
| WAST-07 | User can export filtered results to Excel | WasteDisposalExport class using Maatwebsite/Excel FromQuery + filtered() scope. |
| ELEC-01 | Operator can log electrical incident with doc number (MMDDYY-####) | Creation handled by Phase 5. Index page displays doc_number. Edit modal shows it read-only. |
| ELEC-02 | Operator can record location and assign barangay | Edit modal includes location and barangay fields. |
| ELEC-03 | Operator can record action taken | Edit modal includes action_taken textarea. |
| ELEC-04 | Operator can upload photo | Edit modal with single photo file input. Model media collection 'photo' already defined. |
| ELEC-05 | User can filter by date range, barangay | FilterBar with date_from, date_to, barangay_id. scopeFiltered needs to be added to model. |
| ELEC-06 | User can export filtered results to Excel | ElectricalIncidentExport class using Maatwebsite/Excel. |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework | Project framework |
| Inertia.js | v2 | Server-driven SPA | Project stack |
| Vue 3 | v3 | Frontend framework | Project stack |
| Maatwebsite/Excel | (installed) | Excel export | Already used in Phase 4/6/7 exports |
| Spatie MediaLibrary | (installed) | Photo storage | Already used for all module photos |
| Spatie Activitylog | (installed) | Audit trail | Already configured on both models |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| TanStack Vue Table | (installed) | DataTable columns/sorting | Already used in all index pages |
| shadcn-vue Dialog | (installed) | View/Edit/Lightbox modals | Already used in all index pages |
| CVA (class-variance-authority) | (installed) | StatusBadge variants | Needs 2 new variants: cleaned/pending |
| Lucide Vue | (installed) | Icons (Eye, Pencil, Download) | Already used in all index pages |
| Wayfinder | v0 | TypeScript-safe route imports | Already used in all index pages |

### Alternatives Considered
None -- all technology decisions are locked by the existing stack.

## Architecture Patterns

### Recommended Project Structure
```
app/Http/Controllers/
  WasteDisposalController.php         # index, update, export (3 methods)
  ElectricalIncidentController.php    # index, update, export (3 methods)
app/Http/Requests/
  WasteDisposal/
    UpdateWasteDisposalRequest.php
  ElectricalIncident/
    UpdateElectricalIncidentRequest.php
app/Exports/
  WasteDisposalExport.php
  ElectricalIncidentExport.php
app/Policies/
  WasteDisposalPolicy.php
  ElectricalIncidentPolicy.php
resources/js/pages/modules/
  waste-disposals/Index.vue
  electrical-incidents/Index.vue
resources/js/types/
  waste-disposal.ts
  electrical-incident.ts
tests/Feature/
  WasteDisposalTest.php
  WasteDisposalExportTest.php
  ElectricalIncidentTest.php
  ElectricalIncidentExportTest.php
```

### Pattern 1: Controller Structure (clone from AccidentController)
**What:** 3-method controller: index (paginated + filtered + sorted), update (with photo handling), export (filtered Excel download)
**When to use:** Every module index page in this project
**Example:**
```php
// Source: app/Http/Controllers/AccidentController.php (verified in codebase)
class WasteDisposalController extends Controller
{
    private const SORTABLE_COLUMNS = [
        'doc_number',
        'incident_date',
        'cleanup_at',  // waste-specific: sort by cleanup status
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'cleanup_status']);
        // ... same paginate + withQueryString + through() pattern
        // through() adds photo_before_url, photo_after_url
    }

    public function update(UpdateWasteDisposalRequest $request, WasteDisposal $wasteDisposal): RedirectResponse
    {
        Gate::authorize('update', $wasteDisposal);
        // Same photo-separation + update + addMedia pattern
    }

    public function export(Request $request): BinaryFileResponse
    {
        // Same filter-pass-through pattern
    }
}
```

### Pattern 2: scopeFiltered (must add to both models)
**What:** Query scope that chains `when()` calls for each filter parameter
**When to use:** Both WasteDisposal and ElectricalIncident models need this scope added
**Example:**
```php
// Source: app/Models/Accident.php scopeFiltered pattern (verified)
// WasteDisposal needs:
public function scopeFiltered(Builder $query, array $filters): Builder
{
    return $query
        ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('incident_date', '>=', $date))
        ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('incident_date', '<=', $date))
        ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
        ->when($filters['cleanup_status'] ?? null, function (Builder $q, string $status) {
            return match ($status) {
                'cleaned' => $q->whereNotNull('cleanup_at'),
                'pending' => $q->whereNull('cleanup_at'),
                default => $q,
            };
        });
}
// ElectricalIncident needs simpler version (no cleanup_status):
// date_from, date_to, barangay_id only
```

### Pattern 3: Inertia Index Page (clone from accidents/Index.vue)
**What:** Vue page with FilterBar, DataTable, DataTablePagination, view/edit/lightbox dialogs
**When to use:** Every module index page
**Key details:**
- Import Wayfinder actions (index, update, exportMethod)
- useTableFilters composable for URL-synced filter state
- ColumnDef array with enableSorting per column
- router.post with `_method: 'put'` for photo uploads in edit
- handlePhotoChange function for file inputs

### Pattern 4: StatusBadge for Cleanup Status (new variants needed)
**What:** Two new CVA variants in StatusBadge.vue: `cleaned` (green) and `pending` (existing, but used differently)
**When to use:** Waste disposal table Cleanup column
**Implementation:**
```typescript
// StatusBadge already has 'pending' variant (yellow) -- can reuse directly
// Need to add 'cleaned' variant (green) -- similar to 'positive'/'resolved'
// In the table cell:
h(StatusBadge, {
    status: row.original.cleanup_at ? 'cleaned' : 'pending',
    label: row.original.cleanup_at ? 'Cleaned' : 'Pending',
})
```

### Pattern 5: Before/After Photo Display (waste-specific)
**What:** Side-by-side photo comparison in view modal
**When to use:** Only waste disposal view modal
**Implementation:**
```html
<!-- View modal photo section -->
<div class="flex flex-col gap-3 md:flex-row">
    <div v-if="selectedRecord.photo_before_url" class="cursor-pointer" @click="openLightbox(selectedRecord.photo_before_url!)">
        <img :src="selectedRecord.photo_before_url!" alt="Before" class="size-[120px] rounded-lg border object-cover" />
        <p class="mt-1 text-center text-xs text-muted-foreground">Before</p>
    </div>
    <div v-if="selectedRecord.photo_after_url" class="cursor-pointer" @click="openLightbox(selectedRecord.photo_after_url!)">
        <img :src="selectedRecord.photo_after_url!" alt="After" class="size-[120px] rounded-lg border object-cover" />
        <p class="mt-1 text-center text-xs text-muted-foreground">After</p>
    </div>
</div>
```

### Pattern 6: Datetime Input for cleanup_at
**What:** Native HTML `datetime-local` input for cleanup timestamp
**When to use:** Waste disposal edit modal only
**Implementation approach:** Use inline `<Input type="datetime-local" />` with Label/InputError wrappers (same approach as FormDateInput but with `datetime-local` type). Alternatively, create a small `FormDateTimeInput.vue` component following the exact same pattern as `FormDateInput.vue` but with `type="datetime-local"`. The simpler approach is to just use the native input inline since it's only used once.

### Anti-Patterns to Avoid
- **Do not add routes before export routes:** Export GET routes must appear before parameterized PUT routes in `web.php` to avoid route conflicts (e.g., `waste-disposals/export` must be before `waste-disposals/{wasteDisposal}`)
- **Do not use `useForm.submit()` for photo uploads:** Must use `router.post()` with `_method: 'put'` for multipart form data (established Phase 6/7 pattern)
- **Do not build custom datetime picker:** Native `datetime-local` is sufficient for backfilling cleanup timestamps

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Excel export | Custom CSV/XLSX writer | Maatwebsite/Excel FromQuery + WithHeadings + WithMapping | Handles memory, streaming, formatting |
| Photo storage | File system management | Spatie MediaLibrary addMedia/getFirstMediaUrl | Handles cleanup, thumbnails, collections |
| Filter state sync | Manual URL manipulation | useTableFilters composable | Debounced search, URL sync, clear all |
| Table rendering | Custom HTML table | DataTable + TanStack Vue Table | Sorting, column defs, row IDs |
| Status display | Conditional CSS | StatusBadge with CVA variants | Consistent styling, dot + label |
| Route typing | String concatenation | Wayfinder auto-generated TypeScript functions | Type-safe, auto-updated |

## Common Pitfalls

### Pitfall 1: Missing scopeFiltered on Models
**What goes wrong:** Controller calls `->filtered($filters)` but model has no `scopeFiltered` method, causing runtime error
**Why it happens:** WasteDisposal and ElectricalIncident models were created in Phase 1 without scopeFiltered (only needed when building index pages)
**How to avoid:** Add `scopeFiltered` to both models before building controllers. Follow the Accident/Apprehension model pattern exactly.
**Warning signs:** "Call to undefined method" error on first index page load

### Pitfall 2: Route Ordering for Export
**What goes wrong:** `Route::get('waste-disposals/export', ...)` placed after `Route::put('waste-disposals/{wasteDisposal}', ...)` -- Laravel interprets "export" as a model ID
**Why it happens:** Route registration order matters for parameterized routes
**How to avoid:** Register export route BEFORE the update route (follow existing accidents/apprehensions pattern)
**Warning signs:** 404 or model not found error when clicking Export button

### Pitfall 3: Cleanup Status Filter Not Standard
**What goes wrong:** The `cleanup_status` filter is not a standard column filter -- it's a derived state (null vs not-null on cleanup_at)
**Why it happens:** Unlike barangay_id or date filters, cleanup status requires special handling in scopeFiltered
**How to avoid:** Use `match()` in scopeFiltered to map 'cleaned' -> whereNotNull('cleanup_at'), 'pending' -> whereNull('cleanup_at')
**Warning signs:** Filter dropdown does nothing or shows wrong results

### Pitfall 4: PlaceholderPageTest Needs Updating
**What goes wrong:** Existing PlaceholderPageTest asserts waste-disposals and electrical-incidents render ComingSoon component. After replacing with real controllers, these tests will fail.
**Why it happens:** Phase 7 had the same issue and updated the test
**How to avoid:** Update PlaceholderPageTest to remove waste-disposals and electrical-incidents from the placeholder routes list
**Warning signs:** Test failures in PlaceholderPageTest after route changes

### Pitfall 5: datetime-local Format Mismatch
**What goes wrong:** HTML `datetime-local` expects `YYYY-MM-DDTHH:MM` format but Laravel's datetime cast may serialize differently
**Why it happens:** Format mismatch between frontend and backend
**How to avoid:** Format the cleanup_at value when populating the edit form: `record.cleanup_at ? record.cleanup_at.slice(0, 16) : ''` to get the `YYYY-MM-DDTHH:MM` format. On the backend, Laravel will parse it correctly from the form submission.
**Warning signs:** Datetime field appears blank even when cleanup_at has a value

### Pitfall 6: Barangay Sort Not by Name
**What goes wrong:** Sorting by barangay in the table tries to sort by `barangay_id` (FK integer) instead of the barangay name
**Why it happens:** The CONTEXT.md says Barangay is sortable for waste disposals but the established pattern in Accidents does NOT make barangay sortable
**How to avoid:** CONTEXT.md explicitly lists Barangay as sortable. Add it to SORTABLE_COLUMNS as 'barangay_id'. While this sorts by ID not name, this matches the existing simple pattern. If name-sort is needed, a join would be required -- but the established pattern avoids this complexity.
**Warning signs:** Barangay column sorts in unexpected order (by ID not alphabetically)

## Code Examples

### WasteDisposal Model scopeFiltered (must add)
```php
// Source: Pattern from app/Models/Accident.php, adapted for waste_disposals schema
use Illuminate\Database\Eloquent\Builder;

public function scopeFiltered(Builder $query, array $filters): Builder
{
    return $query
        ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('incident_date', '>=', $date))
        ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('incident_date', '<=', $date))
        ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id))
        ->when($filters['cleanup_status'] ?? null, function (Builder $q, string $status) {
            return match ($status) {
                'cleaned' => $q->whereNotNull('cleanup_at'),
                'pending' => $q->whereNull('cleanup_at'),
                default => $q,
            };
        });
}
```

### ElectricalIncident Model scopeFiltered (must add)
```php
// Source: Pattern from app/Models/Accident.php, adapted for electrical_incidents schema
use Illuminate\Database\Eloquent\Builder;

public function scopeFiltered(Builder $query, array $filters): Builder
{
    return $query
        ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('incident_date', '>=', $date))
        ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('incident_date', '<=', $date))
        ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id));
}
```

### WasteDisposal controller through() for photo URLs
```php
// Source: AccidentController pattern, adapted for waste media collections
$wasteDisposals->through(function (WasteDisposal $w) {
    $w->photo_before_url = $w->getFirstMediaUrl('photo_before');
    $w->photo_after_url = $w->getFirstMediaUrl('photo_after');
    return $w;
});
```

### ElectricalIncident controller through() for photo URL
```php
$electricalIncidents->through(function (ElectricalIncident $e) {
    $e->photo_url = $e->getFirstMediaUrl('photo');
    return $e;
});
```

### StatusBadge New Variants (add to StatusBadge.vue)
```typescript
// Add to statusBadgeVariants.variants.status:
cleaned: 'bg-green-100 text-green-700',
// 'pending' already exists: 'bg-yellow-100 text-yellow-700'

// Add to dotColors:
cleaned: 'bg-green-600',
// 'pending' already exists: 'bg-yellow-600'
```

### Route Registration Pattern
```php
// routes/web.php -- replace placeholder routes with controller routes
// Must register export BEFORE parameterized update route
use App\Http\Controllers\WasteDisposalController;
use App\Http\Controllers\ElectricalIncidentController;

Route::get('waste-disposals', [WasteDisposalController::class, 'index'])->name('waste-disposals.index');
Route::get('waste-disposals/export', [WasteDisposalController::class, 'export'])->name('waste-disposals.export');
Route::put('waste-disposals/{wasteDisposal}', [WasteDisposalController::class, 'update'])->name('waste-disposals.update');
Route::get('electrical-incidents', [ElectricalIncidentController::class, 'index'])->name('electrical-incidents.index');
Route::get('electrical-incidents/export', [ElectricalIncidentController::class, 'export'])->name('electrical-incidents.export');
Route::put('electrical-incidents/{electricalIncident}', [ElectricalIncidentController::class, 'update'])->name('electrical-incidents.update');
```

### TypeScript Type Definitions
```typescript
// resources/js/types/waste-disposal.ts
export interface WasteDisposalData {
    id: number;
    doc_number: string;
    incident_date: string;
    time: string | null;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    action_taken: string | null;
    cenro_notes: string | null;
    cleanup_at: string | null;
    notes: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
    photo_before_url: string | null;
    photo_after_url: string | null;
}

export interface WasteDisposalPageProps {
    wasteDisposals: {
        data: WasteDisposalData[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: Record<string, string | null>;
    barangays: { id: number; name: string }[];
    operators: { id: number; name: string }[];
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Placeholder Route::inertia for waste/electrical | Controller-based routes | Phase 8 (now) | Replace 2 inertia routes with 6 controller routes |
| No scopeFiltered on models | scopeFiltered scope | Phase 8 (now) | Required for index filtering and export |
| StatusBadge has no cleanup variants | Add 'cleaned' variant | Phase 8 (now) | 1 new CVA variant needed |

**Already current:**
- Models fully defined (Phase 1)
- Factories fully defined (Phase 1)
- Media collections registered (Phase 1)
- Sidebar links + badge counts wired (Phase 2)
- Unified form creates records (Phase 5)

## Existing Assets Inventory

### Already Done (DO NOT recreate)
| Asset | Location | Status |
|-------|----------|--------|
| WasteDisposal model | `app/Models/WasteDisposal.php` | Complete -- fillable, casts, relationships, media, activitylog |
| ElectricalIncident model | `app/Models/ElectricalIncident.php` | Complete -- fillable, casts, relationships, media, activitylog |
| WasteDisposalFactory | `database/factories/WasteDisposalFactory.php` | Complete -- all fields |
| ElectricalIncidentFactory | `database/factories/ElectricalIncidentFactory.php` | Complete -- all fields |
| Migrations | `database/migrations/` | Complete -- tables + unified form columns |
| Sidebar links | `AppSidebar.vue` | Complete -- Waste Disposal + Electrical with icons |
| Badge counts | `HandleInertiaRequests.php` | Complete -- wasteDisposals + electricalIncidents counts |
| Route names | `web.php` | Exist as placeholders -- must replace (same names) |

### Must Create
| Asset | Pattern Source |
|-------|---------------|
| WasteDisposalController | AccidentController (3 methods) |
| ElectricalIncidentController | AccidentController (3 methods) |
| UpdateWasteDisposalRequest | UpdateAccidentRequest |
| UpdateElectricalIncidentRequest | UpdateAccidentRequest |
| WasteDisposalExport | AccidentExport |
| ElectricalIncidentExport | AccidentExport |
| WasteDisposalPolicy | AccidentPolicy (viewAny + update, always true) |
| ElectricalIncidentPolicy | AccidentPolicy (viewAny + update, always true) |
| waste-disposals/Index.vue | accidents/Index.vue |
| electrical-incidents/Index.vue | accidents/Index.vue |
| waste-disposal.ts types | accident.ts |
| electrical-incident.ts types | accident.ts |

### Must Modify
| Asset | Change |
|-------|--------|
| WasteDisposal model | Add `scopeFiltered` method |
| ElectricalIncident model | Add `scopeFiltered` method |
| StatusBadge.vue | Add `cleaned` variant to CVA + dotColors |
| routes/web.php | Replace 2 placeholder routes with 6 controller routes |
| PlaceholderPageTest.php | Remove waste-disposals and electrical-incidents from test |

## Open Questions

1. **Barangay sort behavior**
   - What we know: CONTEXT.md lists Barangay as sortable for waste disposals. Existing modules (accidents) do NOT sort by barangay.
   - What's unclear: Should it sort by barangay_id (integer, not alphabetical) or by barangay name (requires join)?
   - Recommendation: Sort by barangay_id to stay consistent with the simple SORTABLE_COLUMNS pattern. If alphabetical sort is needed later, it can be added with a join.

2. **FormDateTimeInput component vs inline**
   - What we know: No FormDateTimeInput component exists. cleanup_at needs datetime-local input. Only used in waste disposal edit modal.
   - What's unclear: Create reusable component or inline?
   - Recommendation: Create a small `FormDateTimeInput.vue` component mirroring `FormDateInput.vue` (just change type to "datetime-local"). It's 1 extra file but maintains consistency with other form wrappers.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=WasteDisposal` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| WAST-01 | Waste index page displays records with doc_number | feature | `php artisan test --compact --filter=WasteDisposalTest` | No -- Wave 0 |
| WAST-02 | Waste edit updates location and barangay | feature | `php artisan test --compact --filter=WasteDisposalTest` | No -- Wave 0 |
| WAST-03 | Waste edit uploads before/after photos via MediaLibrary | feature | `php artisan test --compact --filter=WasteDisposalTest` | No -- Wave 0 |
| WAST-04 | Waste edit updates action_taken and cenro_notes | feature | `php artisan test --compact --filter=WasteDisposalTest` | No -- Wave 0 |
| WAST-05 | Waste edit updates cleanup_at timestamp | feature | `php artisan test --compact --filter=WasteDisposalTest` | No -- Wave 0 |
| WAST-06 | Waste index filters by date range, barangay, cleanup_status | feature | `php artisan test --compact --filter=WasteDisposalTest` | No -- Wave 0 |
| WAST-07 | Waste export downloads Excel with filters | feature | `php artisan test --compact --filter=WasteDisposalExportTest` | No -- Wave 0 |
| ELEC-01 | Electrical index page displays records with doc_number | feature | `php artisan test --compact --filter=ElectricalIncidentTest` | No -- Wave 0 |
| ELEC-02 | Electrical edit updates location and barangay | feature | `php artisan test --compact --filter=ElectricalIncidentTest` | No -- Wave 0 |
| ELEC-03 | Electrical edit updates action_taken | feature | `php artisan test --compact --filter=ElectricalIncidentTest` | No -- Wave 0 |
| ELEC-04 | Electrical edit uploads photo via MediaLibrary | feature | `php artisan test --compact --filter=ElectricalIncidentTest` | No -- Wave 0 |
| ELEC-05 | Electrical index filters by date range, barangay | feature | `php artisan test --compact --filter=ElectricalIncidentTest` | No -- Wave 0 |
| ELEC-06 | Electrical export downloads Excel with filters | feature | `php artisan test --compact --filter=ElectricalIncidentExportTest` | No -- Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=WasteDisposal` or `--filter=ElectricalIncident`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/WasteDisposalTest.php` -- covers WAST-01 through WAST-06
- [ ] `tests/Feature/WasteDisposalExportTest.php` -- covers WAST-07
- [ ] `tests/Feature/ElectricalIncidentTest.php` -- covers ELEC-01 through ELEC-05
- [ ] `tests/Feature/ElectricalIncidentExportTest.php` -- covers ELEC-06

## Sources

### Primary (HIGH confidence)
- **Codebase inspection** -- All patterns verified by reading actual source files:
  - `app/Http/Controllers/AccidentController.php` -- controller template
  - `app/Http/Controllers/ApprehensionController.php` -- controller template
  - `resources/js/pages/modules/accidents/Index.vue` -- Vue page template
  - `resources/js/pages/modules/apprehensions/Index.vue` -- Vue page template
  - `app/Models/WasteDisposal.php` -- model structure verified
  - `app/Models/ElectricalIncident.php` -- model structure verified
  - `app/Models/Accident.php` -- scopeFiltered pattern verified
  - `app/Exports/AccidentExport.php` -- export pattern verified
  - `app/Policies/AccidentPolicy.php` -- policy pattern verified
  - `app/Http/Requests/Accident/UpdateAccidentRequest.php` -- form request pattern
  - `resources/js/types/accident.ts` -- TypeScript type pattern
  - `resources/js/components/StatusBadge.vue` -- CVA variants verified
  - `routes/web.php` -- current route structure
  - `database/migrations/` -- table schemas verified
  - `tests/Feature/ApprehensionTest.php` -- test pattern verified
  - `tests/Feature/PlaceholderPageTest.php` -- needs updating

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- identical to Phases 6/7, all libraries in use
- Architecture: HIGH -- direct clone of AccidentController/Index.vue patterns
- Pitfalls: HIGH -- based on Phase 7 experience and verified codebase analysis
- Validation: HIGH -- test patterns directly cloned from ApprehensionTest/ExportTest

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable -- no external dependencies, all patterns internal)
