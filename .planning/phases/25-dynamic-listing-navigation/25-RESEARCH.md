# Phase 25: Dynamic Listing & Navigation - Research

**Researched:** 2026-03-18
**Domain:** Dynamic data listing with schema-driven columns, database-driven sidebar navigation, server-side filtering/sorting/pagination (Laravel 12 + Inertia v2 + Vue 3 + TanStack Table)
**Confidence:** HIGH

## Summary

Phase 25 replaces 7 hardcoded module listing pages (`violations/Index.vue`, `accidents/Index.vue`, etc.) and the static "Monitoring" sidebar section with a unified dynamic incident listing system. The backend serves a single `IncidentController` index action that reads the `IncidentType.field_schema` JSON to determine which columns to display and how to filter data. The sidebar is rebuilt to render categories/types from the database via shared Inertia props in `HandleInertiaRequests`.

The codebase already has all the foundational pieces: `DataTable.vue` (TanStack wrapper with card slot), `FilterBar.vue`, `DataTablePagination.vue`, `useTableFilters` composable, `CardActionMenu.vue`, `DynamicIcon.vue`, `ConfirmDialog.vue`, and the `Incident`/`IncidentType`/`IncidentCategory` models with their factories. The work is primarily wiring these together with dynamic column generation, adding a `filtered()` scope to the `Incident` model, and restructuring the sidebar component.

**Primary recommendation:** Build a single `IncidentListingController` with an `index()` method that accepts `{incidentType:slug}` route model binding, generates column metadata from `field_schema`, and passes everything to a single `incidents/Index.vue` page component. Adapt the existing `useTableFilters` and `FilterBar` for the new filter set (date range, barangay, operator, search). Replace the static "Monitoring" sidebar section with a dynamic section generated from shared Inertia props.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Per-type routes: each incident type gets `/incidents/{slug}` (e.g., `/incidents/violation-with-ovr`)
- Per-type pages only -- no combined "All Incidents" view
- Old 7 module listing pages and routes removed entirely in Phase 25
- View-only listing -- no inline editing; Edit button navigates to `/incidents/{id}/edit`
- Row click opens read-only view modal (same pattern as current module pages)
- Each listing page has a "+ New [Type Name]" button in page header
- Table columns: shared columns (doc#, date, location, barangay, operator) + first 3-4 non-photo custom fields from field_schema in sort_order
- Sorting on shared columns only -- custom field columns display-only, not sortable
- Filtering: date range, barangay dropdown, operator dropdown, text search across doc_number + location + custom_fields JSON
- View modal: 2-column grid with "Incident Info" + "[Type Name] Details", photos below, ticket section at bottom, edit/delete in footer
- Sidebar: replace static "Monitoring" with dynamic categories from DB; category headers show icon + name with color tint; type items show icon + name + badge count
- Badge counts loaded via shared Inertia prop (HandleInertiaRequests)
- Categories/types loaded from DB on every request via HandleInertiaRequests
- All category sections always expanded (no collapsible toggle)
- Types filtered by user role (allowed_roles); categories with zero visible types hidden
- Mobile card view: doc_number + date header, first 2 custom fields body, barangay + operator + action menu footer
- Mobile filter bar collapses into filter icon button with active filter count badge
- Mobile FAB: "+ New [Type]" navigating to `/incidents/create?type={slug}`
- No export buttons in Phase 25

### Claude's Discretion
- Controller structure and route naming conventions
- Single Vue page component with dynamic props vs multiple approaches
- useTableFilters composable adaptation for dynamic filters
- FilterBar component changes for the new filter set
- DataTable column definition generation from field_schema
- View modal component architecture (shared vs per-section components)
- Backend query strategy for text search across custom_fields JSON
- Pagination defaults and per_page options
- Delete confirmation and soft-delete handling
- Form Request validation for filter/sort params
- Test strategy and coverage scope

### Deferred Ideas (OUT OF SCOPE)
- Report exports with dynamic columns -- Phase 26 (SVC-02)
- Dashboard analytics adaptation -- Phase 26 (SVC-01)
- Ticketing integration for dynamic types -- Phase 26 (SVC-03)
- Data migration from 7 legacy tables -- Phase 27 (MIG-01)
- Old model/controller/component cleanup -- Phase 27
- Configurable show_in_list flag per field in field_schema -- future
- Per-custom-field dropdown filter generation -- future
- Custom field column sorting via JSON_EXTRACT -- future
- "All Incidents" combined view across types -- future
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| LIST-01 | Unified incident listing page shows dynamic columns based on selected type's field schema | Dynamic column generation from `field_schema` array, reuse existing `DataTable.vue` with TanStack `ColumnDef`, shared columns + first 3-4 non-photo custom fields |
| LIST-02 | Sidebar navigation dynamically renders categories and types from database | `HandleInertiaRequests` shared props with `IncidentCategory::ordered()->withActiveTypes()`, role filtering, badge counts via `Incident::query()->selectRaw('incident_type_id, count(*) as count')->groupBy('incident_type_id')` |
| LIST-03 | Incident listing supports filtering, sorting, and pagination on dynamic fields | Adapt `useTableFilters` composable, `filtered()` scope on `Incident` model, text search via `LIKE` on `doc_number`, `location`, and `custom_fields` JSON column |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework, Eloquent ORM, route model binding | Project foundation |
| Inertia.js (Laravel) | v2 | Server-side rendering bridge, shared props | Project standard |
| @inertiajs/vue3 | v2 | Frontend Inertia adapter | Project standard |
| Vue | v3 | Frontend framework | Project standard |
| @tanstack/vue-table | (installed) | Table rendering, column definitions, manual sorting | Already used by DataTable.vue |
| Tailwind CSS | v4 | Styling | Project standard |
| Reka UI | (installed) | Dialog/Sheet components | Already used for modals |
| lucide-vue-next | (installed) | Icons, DynamicIcon component | Already used throughout |
| @vueuse/core | (installed) | useDebounceFn for filter debouncing | Already used by useTableFilters |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| Spatie MediaLibrary | (installed) | Photo display in view modal | When rendering incident photos |
| Spatie Permission | (installed) | Role checking for sidebar type visibility | Role-based filtering |
| Laravel Wayfinder | v0 | TypeScript route generation | All frontend route references |

**Installation:** No new packages needed -- all dependencies already installed.

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/
      IncidentListingController.php    # NEW: index(), show(), destroy()
    Requests/
      Incident/
        ListIncidentsRequest.php        # NEW: filter/sort validation
  Models/
    Incident.php                        # ADD: scopeFiltered(), scopeSearchable()

resources/js/
  pages/
    incidents/
      Index.vue                         # NEW: unified dynamic listing page
  components/
    IncidentViewModal.vue               # NEW: read-only detail modal
  composables/
    useIncidentColumns.ts               # NEW: dynamic column generation
  types/
    incident.ts                         # NEW: listing TypeScript interfaces
```

### Pattern 1: Route Model Binding with Slug
**What:** Use `{incidentType:slug}` route model binding so the URL is `/incidents/violation-with-ovr` rather than `/incidents/3`.
**When to use:** The listing route definition.
**Example:**
```php
// routes/web.php
Route::get('incidents/{incidentType:slug}', [IncidentListingController::class, 'index'])
    ->name('incidents.listing');
Route::get('incidents/{incidentType:slug}/{incident}', [IncidentListingController::class, 'show'])
    ->name('incidents.show');
Route::delete('incidents/{incident}', [IncidentListingController::class, 'destroy'])
    ->name('incidents.destroy');
```

### Pattern 2: Dynamic Column Generation from field_schema
**What:** Generate TanStack `ColumnDef[]` array from the type's `field_schema` at runtime in a composable.
**When to use:** The listing page component.
**Example:**
```typescript
// composables/useIncidentColumns.ts
import type { ColumnDef } from '@tanstack/vue-table';
import type { FieldSchemaEntry } from '@/types/admin';

interface IncidentRow {
    id: number;
    doc_number: string;
    date: string;
    location: string | null;
    barangay: { name: string } | null;
    operator: { name: string } | null;
    custom_fields: Record<string, unknown>;
    // ... photo URLs, ticket info
}

function formatCustomFieldValue(value: unknown, field: FieldSchemaEntry): string {
    if (value === null || value === undefined) return '-';
    if (field.type === 'checkbox') return value ? 'Yes' : 'No';
    if (field.type === 'date') return formatDate(String(value));
    const str = String(value);
    if (field.type === 'textarea' && str.length > 50) return str.substring(0, 50) + '...';
    return str;
}

export function buildColumns(
    fieldSchema: FieldSchemaEntry[],
    options: { onView: (row: IncidentRow) => void; canEdit: (row: IncidentRow) => boolean; canDelete: () => boolean }
): ColumnDef<IncidentRow, unknown>[] {
    const sharedColumns: ColumnDef<IncidentRow, unknown>[] = [
        { accessorKey: 'doc_number', header: 'Doc #', enableSorting: true },
        { accessorKey: 'date', header: 'Date', enableSorting: true, cell: ({ row }) => formatDate(row.original.date) },
        { id: 'location', header: 'Location', enableSorting: true, cell: ({ row }) => row.original.location ?? '-' },
        { id: 'barangay', header: 'Barangay', enableSorting: true, cell: ({ row }) => row.original.barangay?.name ?? '-' },
        { id: 'operator', header: 'Operator', enableSorting: true, cell: ({ row }) => row.original.operator?.name ?? '-' },
    ];

    // Take first 3-4 non-photo custom fields sorted by sort_order
    const displayFields = fieldSchema
        .filter(f => f.type !== 'photo')
        .sort((a, b) => a.sort_order - b.sort_order)
        .slice(0, 4);

    const customColumns: ColumnDef<IncidentRow, unknown>[] = displayFields.map(field => ({
        id: `custom_${field.key}`,
        header: field.label,
        enableSorting: false,
        cell: ({ row }) => formatCustomFieldValue(row.original.custom_fields?.[field.key], field),
    }));

    const actionColumn: ColumnDef<IncidentRow, unknown> = {
        id: 'actions',
        header: 'Actions',
        enableSorting: false,
        // render View, Edit, Delete buttons
    };

    return [...sharedColumns, ...customColumns, actionColumn];
}
```

### Pattern 3: Filtered Scope on Incident Model
**What:** A query scope that applies date range, barangay, operator, and text search filters.
**When to use:** The listing controller's index method.
**Example:**
```php
// Incident model
public function scopeFiltered(Builder $query, array $filters): Builder
{
    return $query
        ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('date', '>=', $date))
        ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('date', '<=', $date))
        ->when($filters['barangay_id'] ?? null, fn (Builder $q, $id) => $q->where('barangay_id', $id))
        ->when($filters['operator_id'] ?? null, fn (Builder $q, $id) => $q->where('operator_id', $id))
        ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(function (Builder $sub) use ($search) {
            $term = '%' . $search . '%';
            $sub->where('doc_number', 'like', $term)
                ->orWhere('location', 'like', $term)
                ->orWhereRaw("JSON_UNQUOTE(custom_fields) LIKE ?", [$term]);
        }));
}
```

### Pattern 4: HandleInertiaRequests Shared Props for Sidebar
**What:** Add `sidebarCategories` and `incidentCounts` to the shared Inertia props so the sidebar can render dynamically.
**When to use:** Every authenticated request.
**Example:**
```php
// HandleInertiaRequests::share()
'sidebarCategories' => fn () => $request->user() ? IncidentCategory::query()
    ->ordered()
    ->withActiveTypes()
    ->get()
    ->map(function (IncidentCategory $category) use ($request) {
        $userRoles = $request->user()->getRoleNames()->toArray();
        $category->setRelation(
            'incidentTypes',
            $category->incidentTypes->filter(function (IncidentType $type) use ($userRoles) {
                return count(array_intersect($userRoles, $type->allowed_roles ?? [])) > 0;
            })->values()
        );
        return $category;
    })
    ->filter(fn ($cat) => $cat->incidentTypes->isNotEmpty())
    ->values() : null,

'incidentCounts' => fn () => $request->user() ? Incident::query()
    ->selectRaw('incident_type_id, count(*) as count')
    ->groupBy('incident_type_id')
    ->pluck('count', 'incident_type_id') : null,
```

### Pattern 5: Dynamic Sidebar Navigation Component
**What:** Replace the static `allSections` "Monitoring" block in `AppSidebar.vue` with a computed section built from `sidebarCategories` shared prop. Each category becomes a sidebar group; each type becomes a sidebar menu item with DynamicIcon and badge count.
**When to use:** The sidebar component restructuring.
**Key consideration:** The existing `NavMain.vue` uses statically imported Lucide icon components (`<component :is="item.icon" />`). Dynamic types use string icon names from the database, requiring `DynamicIcon.vue`. The dynamic section should render separately from `NavMain` to avoid mixing imported components with string-based dynamic icons.

### Pattern 6: View Modal with Two-Section Layout
**What:** A reusable `IncidentViewModal.vue` that displays incident data in two sections: shared fields (doc#, date, location, barangay, operator, time, notes) and custom fields from `field_schema` sorted by `sort_order`. Photos below, ticket section at bottom if applicable.
**When to use:** Row click / view button action.
**Key consideration:** Photos are stored in Spatie MediaLibrary 'photos' collection with `slot` custom property matching field keys. The controller must attach photo URLs to the incident data using `through()` or a computed attribute.

### Anti-Patterns to Avoid
- **Creating 7 separate page components:** The whole point is ONE `incidents/Index.vue` that adapts to any type.
- **Hardcoding custom field column positions:** Must be driven by `field_schema.sort_order`, not by code.
- **Sorting on custom_fields JSON:** Decisions explicitly state sorting on shared columns only. Do not add `JSON_EXTRACT` ORDER BY.
- **Per-type filter dropdowns:** No per-custom-field filters. Only shared filters (date range, barangay, operator, search).
- **Building inline edit forms:** View-only listing. Edit navigates to the Phase 24 dynamic form at `/incidents/{id}/edit`.
- **Caching sidebar data:** At ~3 categories / ~7 types, caching is unnecessary and would complicate cache invalidation when admin changes types.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Table rendering with sorting | Custom table from scratch | `DataTable.vue` (TanStack wrapper) | Already handles desktop/mobile, sort icons, empty state, loading skeleton |
| Pagination UI | Custom pagination | `DataTablePagination.vue` | Already handles page buttons, per-page selector, query string preservation |
| Filter state management | Custom reactive filter state | `useTableFilters` composable | Already handles debounced navigation, clear filters, preserveState |
| Filter bar UI | Custom filter layout | `FilterBar.vue` | Already handles date, select, search filter types with consistent styling |
| Three-dot card menu | Custom dropdown | `CardActionMenu.vue` | Already handles View/Edit/Delete actions with proper click.stop |
| Delete confirmation | Custom confirm dialog | `ConfirmDialog.vue` | Already handles destructive action confirmation pattern |
| Dynamic icon rendering | Custom icon resolver | `DynamicIcon.vue` | Already resolves Lucide icon names to components |
| Sidebar UI components | Custom sidebar elements | `SidebarGroup/SidebarMenu/SidebarMenuButton/SidebarMenuBadge` | Already provides consistent sidebar design system |

**Key insight:** Nearly every UI component needed for this phase already exists. The work is wiring them together with dynamic data, not building new components.

## Common Pitfalls

### Pitfall 1: Tailwind v4 Dynamic Class Purging
**What goes wrong:** Dynamic Tailwind classes constructed at runtime (e.g., `text-${color}-600`) get purged because Tailwind v4 JIT cannot detect them.
**Why it happens:** Tailwind scans source code statically for class names. String interpolation is invisible to the scanner.
**How to avoid:** Use the established static `colorClasses` map pattern from Phase 22. The sidebar icon tinting MUST use a pre-defined map of color -> class strings, not string interpolation.
**Warning signs:** Colors appearing as unstyled/default in production build but working in dev.

### Pitfall 2: N+1 Queries on Listing Page
**What goes wrong:** Loading incidents without eager loading barangay/operator/media causes N+1 queries.
**Why it happens:** Forgetting `->with(['barangay', 'operator', 'media'])` on the query.
**How to avoid:** Always eager load relationships used in the listing. Use `->with(['barangay:id,name', 'operator:id,name'])` for select optimization. For photos, eager load `media` relation.
**Warning signs:** Query count > 30 for a 25-row page.

### Pitfall 3: JSON Search Performance on Large Datasets
**What goes wrong:** `LIKE '%term%'` on the `custom_fields` JSON column triggers full table scans.
**Why it happens:** JSON columns cannot be indexed for arbitrary substring searches.
**How to avoid:** At 14-operator scale with <10K records, this is acceptable. The CONTEXT.md confirms no per-field indexing needed. Use `JSON_UNQUOTE(custom_fields) LIKE ?` for the broadest match across all custom field values. For future scaling, a full-text index on a denormalized text column would be needed.
**Warning signs:** Search queries exceeding 100ms (unlikely at current scale).

### Pitfall 4: Route Conflicts with Existing Module Routes
**What goes wrong:** New `/incidents/{slug}` routes conflict with existing `/incidents/create` route.
**Why it happens:** Laravel matches routes in order. If `{slug}` route is registered before `create`, it tries to find an IncidentType with slug "create".
**How to avoid:** Register specific routes (`/incidents/create`, `/incidents/{id}/edit`) BEFORE the wildcard `/incidents/{incidentType:slug}` route. Alternatively, use a route constraint: `->where('incidentType', '[a-z0-9-]+')`.
**Warning signs:** 404 errors on `/incidents/create`.

### Pitfall 5: Sidebar Overwriting All Sections
**What goes wrong:** Replacing the entire `AppSidebar.vue` allSections array when only the "Monitoring" section should be replaced.
**Why it happens:** Not carefully scoping the dynamic section replacement.
**How to avoid:** Keep the static sections (Overview, Ticketing, Management, Admin) intact. Only replace the "Monitoring" label section with the dynamic category/type rendering. The Overview, Ticketing, Management, and Admin sections remain static.
**Warning signs:** Dashboard, Tickets, Reports, and Admin links disappearing from sidebar.

### Pitfall 6: Missing Role Filtering on Sidebar Types
**What goes wrong:** All types visible to all users regardless of `allowed_roles`.
**Why it happens:** Forgetting to filter types by user role in the HandleInertiaRequests shared prop.
**How to avoid:** The `sidebarCategories` prop MUST filter types by `allowed_roles` intersection with the current user's roles, then hide categories with zero visible types. Same pattern already used in `IncidentController::create()`.
**Warning signs:** Enforcers seeing types they shouldn't access.

### Pitfall 7: View Modal Not Showing Dynamic Photos
**What goes wrong:** Photos don't appear in the view modal.
**Why it happens:** Incident photos use Spatie MediaLibrary's single 'photos' collection with `slot` custom property. The controller must transform media into a key-value map of `slot -> url`.
**How to avoid:** Use `$incident->getMedia('photos')` and map by custom property `slot` to match field_schema photo field keys. Pass the resulting `photo_urls` map with the incident data.
**Warning signs:** Photo thumbnails showing as empty boxes or broken images.

## Code Examples

### Controller Index Action Pattern
```php
// IncidentListingController.php
public function index(ListIncidentsRequest $request, IncidentType $incidentType): Response
{
    $this->authorizeAccess($request->user(), $incidentType);

    $filters = $request->validated();
    $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
        ? $request->input('sort')
        : 'date';
    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
    $perPage = min((int) $request->input('per_page', 25), 100);

    $incidents = Incident::query()
        ->where('incident_type_id', $incidentType->id)
        ->filtered($filters)
        ->with(['barangay:id,name', 'operator:id,name', 'media'])
        ->orderBy($sort, $direction)
        ->paginate($perPage)
        ->withQueryString();

    $incidents->through(function (Incident $incident) use ($incidentType) {
        $photoUrls = [];
        foreach ($incident->getMedia('photos') as $media) {
            $slot = $media->getCustomProperty('slot');
            if ($slot) {
                $photoUrls[$slot] = $media->getUrl();
            }
        }
        $incident->photo_urls = $photoUrls;
        $incident->ticket_info = $incident->tickets()->latest()->first(['tracking_number', 'status', 'department_id']);
        return $incident;
    });

    // Derive display fields from schema (first 3-4 non-photo fields)
    $displayFields = collect($incidentType->field_schema)
        ->filter(fn ($f) => $f['type'] !== 'photo')
        ->sortBy('sort_order')
        ->take(4)
        ->values();

    return Inertia::render('incidents/Index', [
        'incidents' => $incidents,
        'incidentType' => $incidentType,
        'displayFields' => $displayFields,
        'filters' => $filters,
        'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
    ]);
}
```

### Sidebar Dynamic Section Rendering
```vue
<!-- In AppSidebar.vue: dynamic category/type section -->
<SidebarGroup v-for="cat in visibleCategories" :key="cat.id" class="px-2 py-0">
    <SidebarGroupLabel class="flex items-center gap-1.5 font-mono text-[0.59375rem] tracking-[0.1em] uppercase"
        :class="sidebarTextColor[cat.color] ?? 'text-sidebar-foreground/50'"
    >
        <DynamicIcon :name="cat.icon" :size="12" />
        {{ cat.name }}
    </SidebarGroupLabel>
    <SidebarMenu>
        <SidebarMenuItem v-for="type in cat.incident_types" :key="type.id">
            <SidebarMenuButton
                as-child
                :is-active="isCurrentUrl(`/incidents/${type.slug}`)"
                :tooltip="type.name"
                class="data-[active=true]:bg-[#2563eb] data-[active=true]:text-white"
            >
                <Link :href="`/incidents/${type.slug}`">
                    <DynamicIcon :name="type.icon" :size="16" />
                    <span>{{ type.name }}</span>
                </Link>
            </SidebarMenuButton>
            <SidebarMenuBadge v-if="incidentCounts?.[type.id]"
                class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-xs"
            >
                {{ incidentCounts[type.id] }}
            </SidebarMenuBadge>
        </SidebarMenuItem>
    </SidebarMenu>
</SidebarGroup>
```

### Mobile Card Rendering
```vue
<!-- #card slot for DataTable -->
<template #card="{ item }">
    <div class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
         @click="openViewModal(item)">
        <div class="flex items-start justify-between">
            <div class="min-w-0 flex-1">
                <p class="font-mono text-sm font-semibold">{{ item.doc_number }}</p>
                <p class="mt-0.5 text-xs text-muted-foreground">{{ formatDate(item.date) }}</p>
            </div>
            <CardActionMenu
                :can-edit="canEdit(item)"
                :can-delete="canDelete()"
                @view="openViewModal(item)"
                @edit="navigateToEdit(item)"
                @delete="openDeleteDialog(item)"
            >
                <DropdownMenuItem @click.stop="openViewModal(item)">
                    <Eye class="mr-2 size-4" />View
                </DropdownMenuItem>
            </CardActionMenu>
        </div>
        <div class="mt-2 space-y-1 text-sm text-muted-foreground">
            <p v-for="field in mobileDisplayFields" :key="field.key">
                <span class="text-xs">{{ field.label }}:</span>
                {{ formatCustomFieldValue(item.custom_fields?.[field.key], field) }}
            </p>
        </div>
        <div class="mt-2 flex items-center gap-2 text-xs text-muted-foreground">
            <span>{{ item.barangay?.name ?? '-' }}</span>
            <span class="text-border">|</span>
            <span>{{ item.operator?.name ?? '-' }}</span>
        </div>
    </div>
</template>
```

### Text Search Across custom_fields JSON
```php
// MySQL 8 supports JSON_UNQUOTE for extracting text from JSON
// This searches all values within the custom_fields object
$query->where(function (Builder $sub) use ($search) {
    $term = '%' . $search . '%';
    $sub->where('doc_number', 'like', $term)
        ->orWhere('location', 'like', $term)
        ->orWhereRaw("CAST(custom_fields AS CHAR) LIKE ?", [$term]);
});
```
**Note:** `CAST(custom_fields AS CHAR)` converts the entire JSON to a string for LIKE matching. This catches all custom field values but also matches JSON keys. At 14-operator scale this is acceptable. The alternative `JSON_UNQUOTE(JSON_EXTRACT(custom_fields, '$.*'))` only works for top-level values.

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| 7 separate controller index methods | 1 unified controller with route model binding | Phase 25 | Single source of truth for listing logic |
| 7 separate Vue page components (~1100 lines each) | 1 dynamic Vue page (~400 lines) | Phase 25 | Eliminates ~7000 lines of redundant code |
| Static hardcoded sidebar nav items | Database-driven sidebar from shared Inertia props | Phase 25 | Admin can add types/categories without code changes |
| Per-module column definitions | Schema-driven column generation | Phase 25 | Columns adapt to admin field configuration |
| Per-model `filtered()` scope | Unified `Incident::filtered()` with JSON search | Phase 25 | Single query strategy for all types |

**Deprecated/outdated (being removed):**
- `ViolationController::index()`, `AccidentController::index()`, etc. -- replaced by `IncidentListingController::index()`
- `violations/Index.vue`, `accidents/Index.vue`, etc. -- replaced by `incidents/Index.vue`
- Static "Monitoring" section in `AppSidebar.vue` -- replaced by dynamic database-driven section
- `moduleCounts` shared prop -- replaced by `incidentCounts` keyed by type_id

## Open Questions

1. **Edit route for dynamic incidents**
   - What we know: CONTEXT.md says "Edit button navigates to `/incidents/{id}/edit`" using Phase 24 dynamic form pre-filled. Phase 24 currently only has `/incidents/create` route.
   - What's unclear: Whether Phase 24 already has an edit route or if Phase 25 must add it.
   - Recommendation: Add a `GET /incidents/{incident}/edit` route in this phase that renders the Phase 24 form pre-filled with existing data. Keep it minimal -- just the route and controller method that passes existing data to the form.

2. **CardActionMenu "View" action**
   - What we know: Current `CardActionMenu.vue` emits `edit` and `delete` events only. CONTEXT says mobile card action menu should have View, Edit, Delete.
   - What's unclear: Whether to add a `view` emit to CardActionMenu or handle View through the default slot.
   - Recommendation: Use the default slot of `CardActionMenu` to add a custom "View" DropdownMenuItem, keeping the existing component API stable.

3. **Soft-delete behavior**
   - What we know: `Incident` model uses `SoftDeletes`. Existing module controllers call `$model->delete()` which soft-deletes.
   - What's unclear: Whether deleted incidents should be visible anywhere (trash view, admin recovery).
   - Recommendation: Follow existing pattern -- `delete()` soft-deletes, no trash view. Consistent with current module behavior.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=IncidentListing` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| LIST-01 | Dynamic listing returns incidents for a type with field_schema-derived display fields | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| LIST-01 | Dynamic columns include first 3-4 non-photo custom fields | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| LIST-02 | Sidebar shared props contain categories with nested types filtered by role | Feature | `php artisan test --compact --filter=SidebarNavigationTest` | No -- Wave 0 |
| LIST-02 | Categories with zero visible types are hidden | Feature | `php artisan test --compact --filter=SidebarNavigationTest` | No -- Wave 0 |
| LIST-02 | Incident counts per type_id are shared | Feature | `php artisan test --compact --filter=SidebarNavigationTest` | No -- Wave 0 |
| LIST-03 | Date range filter works | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| LIST-03 | Barangay filter works | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| LIST-03 | Operator filter works | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| LIST-03 | Text search matches doc_number, location, and custom_fields | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| LIST-03 | Sorting on shared columns works | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| LIST-03 | Pagination returns correct page size | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| AUTH | Unauthorized role gets 403 | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| AUTH | Viewer can see listing but not delete | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |
| DELETE | Soft-delete removes from listing | Feature | `php artisan test --compact --filter=IncidentListingTest` | No -- Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=IncidentListing`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/DynamicIncident/IncidentListingTest.php` -- covers LIST-01, LIST-03, AUTH, DELETE
- [ ] `tests/Feature/DynamicIncident/SidebarNavigationTest.php` -- covers LIST-02
- [ ] Framework install: Not needed -- Pest v4 already configured

## Sources

### Primary (HIGH confidence)
- **Codebase analysis:** Direct reading of all canonical reference files listed in CONTEXT.md
  - `ViolationController.php` -- SORTABLE_COLUMNS, filtered() scope, Inertia::render pattern
  - `violations/Index.vue` -- Column definitions, filter configs, view/edit modals, card slot pattern (~1100 lines)
  - `DataTable.vue` -- TanStack wrapper with generics, card slot, sort dropdown
  - `FilterBar.vue` -- FilterConfig[] interface, search/select/date types
  - `useTableFilters.ts` -- Debounced navigation, reactive filter state
  - `AppSidebar.vue` -- Static allSections, filteredSections computed, NavMain usage
  - `NavMain.vue` -- SidebarGroup/Menu/Button rendering
  - `HandleInertiaRequests.php` -- Shared props pattern (moduleCounts, auth)
  - `Incident.php` -- Model structure, relationships, media collection
  - `IncidentType.php` -- field_schema cast, active/ordered scopes, slug generation
  - `IncidentCategory.php` -- withActiveTypes scope, ordered scope
  - `DynamicIcon.vue` -- Lucide icon name -> component resolution
  - `CardActionMenu.vue` -- Three-dot dropdown with default slot
  - `ConfirmDialog.vue` -- Destructive action confirmation
  - `DynamicTypeSelector.vue` -- colorClasses/iconColorClasses static maps for Tailwind v4
  - `IncidentFactory.php`, `IncidentTypeFactory.php`, `IncidentCategoryFactory.php` -- Test factories
  - `StoreDynamicIncidentTest.php` -- Test patterns (14 tests, beforeEach setup)
  - `routes/web.php` -- Current route structure
  - `FieldSchemaValidator.php` -- 8 valid field types reference

### Secondary (MEDIUM confidence)
- MySQL 8 JSON functions (`CAST(custom_fields AS CHAR) LIKE ?`) -- based on MySQL documentation and the project's MySQL 8 stack

### Tertiary (LOW confidence)
- None -- all findings verified against codebase

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all packages already installed, versions confirmed by CLAUDE.md and package.json
- Architecture: HIGH -- all patterns derived from existing codebase patterns with minor adaptations
- Pitfalls: HIGH -- identified from actual codebase patterns (Tailwind v4 JIT, N+1, route ordering)

**Research date:** 2026-03-18
**Valid until:** 2026-04-18 (stable, project-specific patterns)
