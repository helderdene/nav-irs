# Phase 6: Traffic Violations - Research

**Researched:** 2026-03-08
**Domain:** Laravel + Inertia/Vue index page with tabbed views, edit/view modals, photo handling, filtering, and Excel export
**Confidence:** HIGH

## Summary

Phase 6 builds the Traffic Violations index page -- a tabbed view that displays With-OVR and Without-OVR violations in separate DataTable instances with per-tab filtering and export. Creation is already handled by Phase 5's unified incident entry form, so this phase focuses exclusively on index, view, edit, and export functionality.

The primary technical challenge is the two-tab architecture on a single page, where each tab presents different table columns, different edit modal fields, and separate export endpoints. The established Phase 4 CCTV Requests pattern provides a near-complete template: the same controller structure (index + update + export), the same Vue page composition (FilterBar + DataTable + DataTablePagination + modals), and the same useTableFilters composable. The additions are: a tab component (shadcn Tabs needs installation), photo display in view/edit modals, sidebar sub-item navigation with per-variant badge counts, and splitting the Violation model's `scopeFiltered` by `has_ovr`.

The Violation model, ViolationOutcome enum, ViolationFactory, and database schema already exist from Phase 1. Media collections (`photo_before`, `photo_after`, `ovr_photo`) are registered. The violation types and vehicle types lists are defined in ViolationOvrFields.vue and ViolationNoOvrFields.vue. All shared UI components (DataTable, FilterBar, StatusBadge, FormField, FormSelect, PhotoUpload, etc.) are proven from Phases 3-5.

**Primary recommendation:** Follow the Phase 4 CctvRequestController + Index.vue as the structural template, adding a `tab` query parameter to split the index query by `has_ovr`, and install the shadcn Tabs component for the tab UI.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Single `/violations` page with two tabs: "With OVR" and "Without OVR"
- Tabs sit above the filter bar -- switching tabs resets filters
- Tab state stored in URL query parameter (`?tab=with-ovr` or `?tab=without-ovr`) for bookmarkability
- Default tab: With OVR
- Single sidebar link "Traffic Violations" with sub-items showing separate badge counts per variant
- With OVR tab columns: Doc #, Date, Violation Type, Vehicle Type, Plate #, Location, Enforcer, OVR #, Operator, Actions
- Without OVR tab columns: Doc #, Date, Violation Type, Vehicle Type, Plate #, Location, Outcome (StatusBadge), Action Taken (truncated), Operator, Actions
- Row actions: View (eye) and Edit (pencil) only -- no delete
- Clicking row does NOT open detail -- only eye icon does
- Doc number is read-only; all other fields editable
- Photos can be added but not removed (audit rule)
- OVR status cannot be changed after creation
- Edit modal includes photo upload capability
- View modal: 2-column key-value layout with inline photo thumbnails (120-150px), lightbox on click
- Edit modal: Dialog matching Phase 4 pattern, 2-column grid desktop / 1-column mobile
- Shared filter bar: Date From, Date To, Violation Type dropdown, Barangay dropdown
- Filters reset when switching tabs
- Per-tab export respecting current filter state
- File naming: `Violations_WithOVR_YYYY-MM-DD.xlsx` and `Violations_NoOVR_YYYY-MM-DD.xlsx`
- Uses Maatwebsite/Excel (already installed)

### Claude's Discretion
- Tab component styling (shadcn Tabs or custom)
- Photo lightbox implementation (simple overlay vs library)
- Filter bar violation type options (hardcoded list vs DB distinct query)
- Edit modal field ordering
- Loading/empty states for each tab
- Flash message text for edit/export actions
- Pagination default (25 rows per Phase 4 pattern)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| VOVR-01 | Operator can log violation with type, vehicle type, plate number, location, barangay | Creation already handled by Phase 5 unified form; this phase builds index/edit to display and modify these fields |
| VOVR-02 | Operator can assign CTPMO enforcer name and CCTV operator | Edit modal includes enforcer_name and operator fields; ViolationController update method |
| VOVR-03 | Operator can upload before/after photos and OVR photo | Edit modal photo upload using PhotoUpload component with existingPhotos prop; Spatie MediaLibrary collections already registered |
| VOVR-04 | Doc number auto-generated with -A suffix | Already implemented in IncidentService; displayed read-only in view/edit modals |
| VOVR-05 | Operator can enter OVR/NV-series citation number | With-OVR edit modal includes ovr_number field |
| VOVR-06 | User can filter by violation type, date range, barangay | FilterBar with shared filter configs across both tabs; scopeFiltered on Violation model |
| VOVR-07 | User can export filtered results to Excel | ViolationWithOvrExport class using Maatwebsite/Excel, following CctvRequestExport pattern |
| VNOV-01 | Operator can log violation with same fields minus OVR number | Creation via Phase 5; edit modal for without-OVR variant excludes ovr_number, enforcer_name |
| VNOV-02 | Operator can record action_taken as free text | Without-OVR edit modal includes FormTextarea for action_taken |
| VNOV-03 | Operator can set outcome: Resolved/Unresolved/Pending | Without-OVR edit modal includes FormSelect with ViolationOutcome options |
| VNOV-04 | User can filter and export same as with-OVR module | Same FilterBar + ViolationNoOvrExport class |
</phase_requirements>

## Standard Stack

### Core (Already Installed)
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework | Project foundation |
| Inertia.js | v2 | SPA bridge | Project foundation |
| Vue 3 | v3 | Frontend framework | Project foundation |
| Maatwebsite/Excel | (installed) | Excel export | Used in Phase 4 CctvRequestExport |
| Spatie MediaLibrary | (installed) | Photo storage/retrieval | Used across all modules |
| TanStack Vue Table | (installed) | DataTable | Used in Phase 3/4 |
| shadcn-vue | new-york-v4 | UI components | Project UI library |

### Supporting (Need to Add)
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| shadcn-vue Tabs | latest | Tab component | `npx shadcn-vue@latest add tabs` -- needed for With/Without OVR tab switching |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| shadcn Tabs | Custom div+button tabs | shadcn Tabs provides accessible, styled tabs with built-in active state; minor install overhead but consistent with project UI library |
| Photo lightbox library | Simple CSS overlay with dialog | A `<dialog>` or shadcn Dialog overlay is sufficient for showing full-size photos; no external library needed |
| DB distinct query for violation types | Hardcoded list from ViolationOvrFields.vue | Hardcoded list is simpler and matches what the unified form offers; DB query would only show types already used |

**Discretion Recommendations:**
- **Tab component:** Use shadcn Tabs (install via CLI) -- consistent with project UI, accessible, minimal effort
- **Photo lightbox:** Simple shadcn Dialog overlay showing full-size image -- no external library needed
- **Violation type options:** Hardcoded list matching ViolationOvrFields.vue (21 types) -- consistent with creation form
- **Edit modal field ordering:** Match the order in the unified form TypeFields components
- **Loading/empty states:** Reuse DataTable built-in loading skeleton and empty state (already has Inbox icon + "No records found")
- **Flash messages:** "Violation updated successfully." for edit, standard browser download for export
- **Pagination:** 25 rows default (Phase 4 pattern)

**Installation:**
```bash
npx shadcn-vue@latest add tabs
```

## Architecture Patterns

### Recommended Project Structure
```
app/
├── Http/
│   ├── Controllers/
│   │   └── ViolationController.php          # index, update, export (no store/destroy)
│   └── Requests/
│       └── Violation/
│           └── UpdateViolationRequest.php    # Form request with has_ovr-aware rules
├── Exports/
│   ├── ViolationWithOvrExport.php            # Excel export for with-OVR tab
│   └── ViolationNoOvrExport.php              # Excel export for without-OVR tab
├── Policies/
│   └── ViolationPolicy.php                   # update authorization
resources/js/
├── pages/modules/violations/
│   └── Index.vue                             # Main tabbed page
├── types/
│   └── violation.ts                          # ViolationData + ViolationPageProps types
```

### Pattern 1: Tabbed Index Page with URL-Synced Tab State
**What:** Single controller index method receives a `tab` query parameter to filter `has_ovr`. The Vue page reads `tab` from props/URL and renders the correct tab content.
**When to use:** When two variants of the same model share the same page but have different column sets.
**Example:**
```php
// ViolationController::index
public function index(Request $request): Response
{
    $tab = $request->input('tab', 'with-ovr');
    $hasOvr = $tab === 'with-ovr';

    $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

    $violations = Violation::query()
        ->where('has_ovr', $hasOvr)
        ->filtered($filters)
        ->with(['barangay', 'operator'])
        ->orderBy($sort, $direction)
        ->paginate($perPage)
        ->withQueryString();

    return Inertia::render('modules/violations/Index', [
        'violations' => $violations,
        'filters' => $filters,
        'tab' => $tab,
        'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'violationTypes' => Violation::VIOLATION_TYPES,
    ]);
}
```

### Pattern 2: Tab Switching with Filter Reset
**What:** When user switches tabs, navigate via Inertia router with new `tab` param and clear all filter values.
**When to use:** When filter state is per-tab and should not persist across tab changes.
**Example:**
```typescript
function switchTab(newTab: string): void {
    router.get(violationsIndex().url, { tab: newTab }, {
        preserveState: false,
        preserveScroll: false,
    });
}
```

### Pattern 3: Photo Display in View Modal with Lightbox
**What:** View modal shows photo thumbnails in a row. Each photo is a media URL from Spatie MediaLibrary. Clicking a thumbnail opens a simple Dialog overlay with the full-size image.
**When to use:** Any module with photo evidence display.
**Example:**
```typescript
// Photo URLs come from controller via getFirstMediaUrl
const photoUrls = computed(() => ({
    photo_before: selectedViolation.value?.photo_before_url,
    photo_after: selectedViolation.value?.photo_after_url,
    ovr_photo: selectedViolation.value?.ovr_photo_url,
}));
```

### Pattern 4: Edit Modal with Photo Upload (Add-Only)
**What:** Edit modal uses the existing PhotoUpload component with `existingPhotos` prop for already-uploaded photos and `modelValue` for new uploads. Photos cannot be removed (COMP-04 audit rule). The PhotoUpload component's remove button should be hidden when `isSubmitted` is true or via a new `allowRemove` prop.
**When to use:** Any edit form where photos can be added post-creation.
**Key detail:** The edit form must use `router.post()` with `_method: 'PUT'` for file uploads (Inertia/Laravel multipart limitation -- PUT requests cannot carry files directly).

### Pattern 5: Sidebar Sub-Items with Per-Variant Counts
**What:** NavItem type extended with optional `children` array. NavMain renders sub-items using SidebarMenuSub components when children exist.
**When to use:** When a sidebar link has sub-categories.
**Key detail:** The sidebar components SidebarMenuSub, SidebarMenuSubButton, SidebarMenuSubItem are already installed from shadcn-vue but not yet used. The NavItem type needs extending with optional `children` field, and NavMain needs updated template logic.

### Anti-Patterns to Avoid
- **Separate routes for each tab:** Do NOT create `/violations/with-ovr` and `/violations/without-ovr` as separate pages. Use a single `/violations?tab=with-ovr` route to keep sidebar navigation simple and consistent.
- **Client-side tab filtering:** Do NOT fetch all violations and filter in JS. The `has_ovr` filter must be server-side so pagination counts are correct.
- **PUT with file uploads:** Inertia cannot send files via PUT. Must use POST with `_method: 'PUT'` spoofing. Use `router.post(url, { _method: 'put', ...data })` or `form.post(url, { _method: 'put' })`.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Tab UI | Custom div+button tabs with ARIA | `npx shadcn-vue@latest add tabs` | Accessible, styled, consistent with project |
| Photo lightbox | Custom modal with scroll lock, backdrop, key handlers | shadcn Dialog wrapping an `<img>` tag | Dialog already handles focus trap, escape key, backdrop click |
| Excel export | Manual CSV generation or PhpSpreadsheet | Maatwebsite/Excel `FromQuery` + `WithMapping` | Already used in Phase 4; handles streaming, memory |
| File upload with PUT | Raw XMLHttpRequest | Inertia `router.post` with `_method: 'PUT'` + FormData | Standard Laravel/Inertia pattern for multipart PUT |
| URL-synced filters | Manual pushState/popstate | `useTableFilters` composable + Inertia router | Already proven in Phase 4 |

**Key insight:** This phase is almost entirely a replication of Phase 4's patterns with the addition of tabs. Every non-tab piece (filter bar, data table, pagination, modals, export) has a direct precedent.

## Common Pitfalls

### Pitfall 1: PUT Requests with File Uploads
**What goes wrong:** Inertia/Laravel cannot handle file uploads in PUT requests because HTML forms only support GET/POST. Using `form.put()` with File objects in the data results in files being silently dropped.
**Why it happens:** Browser FormData limitation -- multipart encoding only works with POST.
**How to avoid:** Use `form.post(url, { _method: 'put', preserveScroll: true })` or `router.post(url, { _method: 'put', ...formData })`. Laravel's form method spoofing handles the rest.
**Warning signs:** Photos appear to submit but are null on the server.

### Pitfall 2: Tab State Loss on Filter Actions
**What goes wrong:** Applying a filter or sorting causes the page to reload at the default tab (with-ovr) instead of staying on the current tab.
**Why it happens:** The `tab` query parameter is not included when building filter/sort URLs.
**How to avoid:** Include `tab` in all router.get() params within useTableFilters and handleSortingChange. Pass `tab` as part of the base filter state or append it in the visit params.
**Warning signs:** User switches to "Without OVR" tab, applies a date filter, and gets bounced back to "With OVR".

### Pitfall 3: Media URL Serialization
**What goes wrong:** Spatie MediaLibrary URLs are not automatically included in Eloquent serialization / Inertia props.
**Why it happens:** Media URLs require calling `getFirstMediaUrl('collection_name')` which is not a model attribute.
**How to avoid:** Add accessor methods or append computed URLs in the controller before passing to Inertia. Use `$violations->through()` or a resource/transform to add URLs.
**Warning signs:** Photo thumbnails show broken images or null URLs.

### Pitfall 4: Photo Remove Button in Edit Modal
**What goes wrong:** The existing PhotoUpload component has a remove (X) button on uploaded photos. If exposed in the edit modal, users could delete existing evidence photos, violating COMP-04.
**Why it happens:** PhotoUpload was designed for creation flow where removal before submit is valid.
**How to avoid:** For existing photos, render them as static thumbnails (not through PhotoUpload's remove flow). Only use PhotoUpload for adding new photos to empty slots. Alternatively, pass `isSubmitted: true` to disable the remove button for existing photos.
**Warning signs:** Users clicking X on existing photos in edit mode.

### Pitfall 5: Pagination Props Structure
**What goes wrong:** Assuming paginated data is nested under `.meta` or `.data.meta`.
**Why it happens:** Different pagination serialization formats (Inertia vs API Resources).
**How to avoid:** Follow Phase 4 pattern exactly -- Laravel paginator via Inertia uses flat structure: `{ data: [], current_page, last_page, per_page, total, from, to }`.
**Warning signs:** "Cannot read property 'current_page' of undefined" errors.

### Pitfall 6: Sidebar Sub-Items Breaking Existing Layout
**What goes wrong:** Adding children/sub-items to the NavItem type and NavMain template could break the existing sidebar rendering for items without children.
**Why it happens:** Template logic change affects all sidebar items.
**How to avoid:** Use optional `children?: NavItem[]` and only render SidebarMenuSub when children exist. Use `v-if="item.children?.length"` to conditionally render.
**Warning signs:** Other sidebar links disappear or lose their styling.

## Code Examples

### ViolationController Index Method Pattern
```php
// Source: Adapted from CctvRequestController (app/Http/Controllers/CctvRequestController.php)
public function index(Request $request): Response
{
    $tab = $request->input('tab', 'with-ovr');
    $hasOvr = $tab === 'with-ovr';

    $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

    $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
        ? $request->input('sort')
        : 'violation_date';
    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
    $perPage = min((int) $request->input('per_page', 25), 100);

    $violations = Violation::query()
        ->where('has_ovr', $hasOvr)
        ->filtered($filters)
        ->with(['barangay', 'operator'])
        ->orderBy($sort, $direction)
        ->paginate($perPage)
        ->withQueryString();

    // Append media URLs to each violation
    $violations->through(function (Violation $v) {
        $v->photo_before_url = $v->getFirstMediaUrl('photo_before');
        $v->photo_after_url = $v->getFirstMediaUrl('photo_after');
        $v->ovr_photo_url = $v->getFirstMediaUrl('ovr_photo');
        return $v;
    });

    return Inertia::render('modules/violations/Index', [
        'violations' => $violations,
        'filters' => $filters,
        'tab' => $tab,
        'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'violationTypes' => Violation::VIOLATION_TYPES,
    ]);
}
```

### Update Method with Photo Handling
```php
// Source: Adapted from CctvRequestController::update + IncidentService::handlePhotos
public function update(UpdateViolationRequest $request, Violation $violation): RedirectResponse
{
    Gate::authorize('update', $violation);

    $validated = $request->validated();

    // Remove photo fields from validated data (handled separately)
    $photoFields = ['photo_before', 'photo_after', 'ovr_photo'];
    $photos = array_intersect_key($validated, array_flip($photoFields));
    $data = array_diff_key($validated, array_flip($photoFields));

    $violation->update($data);

    // Add new photos (never remove existing -- COMP-04)
    foreach ($photos as $collection => $file) {
        if ($file instanceof \Illuminate\Http\UploadedFile) {
            $violation->addMedia($file)->toMediaCollection($collection);
        }
    }

    return back()->with('success', 'Violation updated successfully.');
}
```

### Export Class Pattern
```php
// Source: Adapted from CctvRequestExport (app/Exports/CctvRequestExport.php)
class ViolationWithOvrExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(public array $filters = []) {}

    public function query(): Builder
    {
        return Violation::query()
            ->where('has_ovr', true)
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('violation_date', 'desc');
    }

    public function headings(): array
    {
        return ['Doc #', 'Date', 'Violation Type', 'Vehicle Type', 'Plate #', 'Location', 'Enforcer', 'OVR #', 'Operator'];
    }

    public function map(mixed $row): array
    {
        return [
            $row->doc_number,
            $row->violation_date?->format('m/d/Y'),
            $row->violation_type,
            $row->vehicle_type,
            $row->plate_number,
            $row->location,
            $row->enforcer_name,
            $row->ovr_number,
            $row->operator?->name,
        ];
    }
}
```

### Vue Tab Switching with Filter Reset
```typescript
// Source: Pattern derived from useTableFilters + Inertia router
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';

const currentTab = computed(() => props.tab);

function switchTab(newTab: string): void {
    router.get(violationsIndex().url, { tab: newTab }, {
        preserveState: false,
        preserveScroll: false,
    });
}
```

### Sidebar Sub-Items Pattern
```typescript
// Source: shadcn-vue sidebar components (already installed)
// NavItem type extension:
export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    badge?: number;
    permissions?: string[];
    children?: NavItem[];  // NEW: optional sub-items
};

// In AppSidebar.vue, Traffic Violations with sub-items:
{
    title: 'Traffic Violations',
    href: '/violations',
    icon: AlertCircle,
    permissions: ['admin', 'operator', 'enforcer'],
    children: [
        { title: 'With OVR', href: '/violations?tab=with-ovr' },
        { title: 'Without OVR', href: '/violations?tab=without-ovr' },
    ],
}
```

### Violation Model scopeFiltered
```php
// Source: Adapted from CctvRequest::scopeFiltered
public function scopeFiltered(Builder $query, array $filters): Builder
{
    return $query
        ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('violation_date', '>=', $date))
        ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('violation_date', '<=', $date))
        ->when($filters['violation_type'] ?? null, fn (Builder $q, string $type) => $q->where('violation_type', $type))
        ->when($filters['barangay_id'] ?? null, fn (Builder $q, int $id) => $q->where('barangay_id', $id));
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Separate pages per variant | Tabbed single page with URL params | Project decision (Phase 6) | Simpler routing, single sidebar link |
| File uploads via PUT | POST with _method spoofing | Laravel/Inertia standard | Required for multipart uploads |

**Already current:**
- Maatwebsite/Excel FromQuery pattern (used in Phase 4)
- Spatie MediaLibrary single-file collections (used in Phase 1/5)
- shadcn-vue Dialog for modals (used in Phase 4)
- useTableFilters composable for URL-synced filters (used in Phase 4)

## Open Questions

1. **Violation type list synchronization**
   - What we know: ViolationOvrFields.vue and ViolationNoOvrFields.vue both define 21 identical violation types inline. The Violation model does not have a VIOLATION_TYPES constant.
   - What's unclear: Should the canonical list live on the model (like CctvRequest::CASE_TYPES) or stay frontend-only?
   - Recommendation: Add `Violation::VIOLATION_TYPES` constant on the model for server-side validation and pass to frontend, matching the CctvRequest pattern. Keep frontend components importing from this via props.

2. **Scene photo for Without-OVR violations**
   - What we know: The Violation model registers `photo_before`, `photo_after`, and `ovr_photo` collections. The IncidentService maps `vio-no-ovr` to `photo_before` and `photo_after`. The CONTEXT.md mentions "Scene Photo (if any)" for without-OVR view.
   - What's unclear: Whether "scene photo" means `photo_before` or a separate collection.
   - Recommendation: Treat `photo_before` as the scene photo for without-OVR violations. The view modal can label it "Scene Photo" for without-OVR context.

3. **HandleInertiaRequests badge count split**
   - What we know: Currently `moduleCounts.violations` is a single `Violation::count()`. The CONTEXT.md wants separate badge counts per variant.
   - What's unclear: Exact format -- should it be `{ withOvr: N, withoutOvr: N }` or two separate keys?
   - Recommendation: Split into `violationsWithOvr` and `violationsWithoutOvr` in the moduleCounts. Update AppSidebar badgeMap accordingly.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=ViolationTest` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| VOVR-01 | Index shows with-OVR violations with correct fields | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VOVR-02 | Edit updates enforcer_name and operator | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VOVR-03 | Edit adds photos via Spatie MediaLibrary | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VOVR-04 | Doc number with -A suffix displayed read-only | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VOVR-05 | Edit updates ovr_number | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VOVR-06 | Index filters by violation_type, date range, barangay | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VOVR-07 | Export with-OVR filtered to Excel | feature | `php artisan test --compact --filter=ViolationExportTest` | No -- Wave 0 |
| VNOV-01 | Index shows without-OVR violations | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VNOV-02 | Edit updates action_taken text | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VNOV-03 | Edit updates outcome enum | feature | `php artisan test --compact --filter=ViolationTest` | No -- Wave 0 |
| VNOV-04 | Export without-OVR filtered to Excel | feature | `php artisan test --compact --filter=ViolationExportTest` | No -- Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=Violation`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/ViolationTest.php` -- covers VOVR-01 through VOVR-06, VNOV-01 through VNOV-03
- [ ] `tests/Feature/ViolationExportTest.php` -- covers VOVR-07, VNOV-04
- [ ] Framework install: `npx shadcn-vue@latest add tabs` -- shadcn Tabs component not yet installed

## Sources

### Primary (HIGH confidence)
- Existing codebase: `app/Http/Controllers/CctvRequestController.php` -- reference controller pattern
- Existing codebase: `resources/js/pages/modules/cctv-requests/Index.vue` -- reference Vue page pattern
- Existing codebase: `app/Exports/CctvRequestExport.php` -- reference export pattern
- Existing codebase: `app/Models/Violation.php` -- model with media collections, relationships, casts
- Existing codebase: `app/Models/CctvRequest.php` -- scopeFiltered pattern to replicate
- Existing codebase: `app/Enums/ViolationOutcome.php` -- enum for outcome field
- Existing codebase: `database/migrations/0001_01_01_000011_create_violations_table.php` -- schema reference
- Existing codebase: `resources/js/components/PhotoUpload.vue` -- photo upload with existingPhotos support
- Existing codebase: `resources/js/components/StatusBadge.vue` -- resolved/unresolved/pending variants exist
- Existing codebase: `resources/js/components/ui/sidebar/index.ts` -- SidebarMenuSub components available
- Existing codebase: `tests/Feature/CctvRequestTest.php` -- reference test patterns
- Existing codebase: `tests/Feature/CctvRequestExportTest.php` -- reference export test patterns

### Secondary (MEDIUM confidence)
- shadcn-vue Tabs component available via `npx shadcn-vue@latest add tabs` (inferred from components.json configuration)
- Inertia POST with `_method` spoofing for file uploads (standard Laravel/Inertia pattern)

### Tertiary (LOW confidence)
- None

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - all libraries already installed and proven in Phase 4
- Architecture: HIGH - direct replication of Phase 4 CctvRequest patterns with tabs addition
- Pitfalls: HIGH - identified from actual codebase patterns and known Laravel/Inertia limitations
- Tabs component: MEDIUM - shadcn Tabs not yet installed but shadcn-vue CLI is configured and tested

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable -- all dependencies are locked project versions)
