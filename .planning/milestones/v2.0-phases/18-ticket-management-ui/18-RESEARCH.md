# Phase 18: Ticket Management UI - Research

**Researched:** 2026-03-16
**Domain:** Full-stack ticket management UI (Laravel + Inertia + Vue 3)
**Confidence:** HIGH

## Summary

Phase 18 builds the Ticket Management UI -- the primary interface for operators, enforcers, and admins to manage ticket lifecycle. The backend (TicketService, Ticket model, TicketStatus enum, TicketStatusHistory) was built in Phase 16, and reporter fields were added to the incident form in Phase 17. This phase is purely about building controllers, routes, Vue pages/components, and dashboard integrations.

The codebase has well-established patterns for every feature needed: DataTable with server-side sorting/filtering/pagination (CctvRequest Index page), FilterBar with search + select filters, StatusBadge with CVA variants, export via Maatwebsite Excel, DashboardService for metrics, and SummaryCards for dashboard widgets. The only genuinely new UI element is the vertical timeline component for status change history -- everything else follows existing patterns.

**Primary recommendation:** Follow existing module page patterns exactly (CctvRequestController for list/export, DataTable + FilterBar for frontend, DashboardService for metrics), add new StatusBadge variants for ticket statuses, and build a new TicketTimeline component for the detail page.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- "Tickets" as top-level sidebar nav item alongside Dashboard, Modules, Reports
- Full DataTable page at /tickets with server-side sorting, filtering, and pagination
- FilterBar with: search (tracking #), status dropdown, department dropdown, date range, incident type dropdown
- Compact columns: Tracking #, Status (badge), Incident Type, Department, Reporter Name, Date Created
- Reporter phone hidden from Enforcer and Viewer roles in all views
- Export button in FilterBar -- exports current filtered results to .xlsx via PhpSpreadsheet (Maatwebsite Excel)
- Mobile card view using DataTable #card slot pattern
- Ticket detail page at /tickets/{id} -- separate full page, not a modal
- Vertical timeline with dots for status change history -- left-aligned, chronological (oldest first)
- Department dropdown + Assign button on detail page (active departments only)
- Auto-transitions Open -> Assigned per Phase 16 TicketService.assignDepartment()
- Only operators and admins can assign departments
- Full lifecycle controls for operators/admins: Assign, In Progress, Resolve (with notes modal), Close
- Enforcers: mark In Progress and Resolve (with required resolution notes) only
- Viewers: read-only, no action buttons
- Enforcers mapped to departments via department_id FK on users table
- Enforcers see ONLY tickets assigned to their department -- filtered at query level
- Same /tickets route for all roles -- role-filtered data and UI
- Dashboard ticket summary: 4 cards (Open, Assigned, In Progress, Avg Resolution Time) above existing module charts
- Dashboard cards respect existing filters (year, month, barangay via incident morph relation)
- Department performance metrics: table showing department name, tickets assigned, resolved, avg resolution time
- Department performance visible to admin and operator roles only

### Claude's Discretion
- Exact DataTable column widths and sort defaults
- Detail page layout structure (sections, grid arrangement)
- Timeline component internal styling
- Export column ordering and formatting
- Status action button placement and styling on detail page
- How department_id migration interacts with existing user management UI (minimal change -- add department select to user edit form)
- Department performance table/chart component design

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| ASGN-02 | Operator can assign a ticket to a department from dropdown | TicketService.assignDepartment() exists; need TicketController.assign() endpoint + department select on detail page |
| ASGN-03 | Assigned responder can update ticket status to In Progress | TicketService.transition() exists; need TicketController.transition() endpoint + role-gated action button |
| ASGN-04 | Assigned responder can resolve a ticket with required resolution notes | TicketService.transition() with note validation exists; need resolve modal on detail page |
| ASGN-05 | Admin can view department performance (tickets assigned/resolved, avg resolution time) | Need DashboardService.getTicketsByDepartment() method + DepartmentPerformance dashboard component |
| TKUI-01 | Operator can view ticket list with filtering by status, department, date range, incident type | Follow CctvRequestController.index() pattern with DataTable + FilterBar |
| TKUI-02 | Operator can view ticket detail page with full info and status change timeline | New Show page + TicketTimeline component (new UI element) |
| TKUI-03 | Operator can export filtered ticket list to Excel | Follow CctvRequestExport pattern with Maatwebsite Excel |
| TKUI-04 | Dashboard shows ticket summary widget (open/assigned/in-progress counts, avg resolution time) | Follow SummaryCards pattern + DashboardService.getTicketSummary() |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel | v12 | Backend framework | Project foundation |
| Inertia.js | v2 (server + client) | SPA bridge | Server-driven page rendering |
| Vue 3 | v3 | Frontend framework | Composition API + script setup |
| TanStack Table | (via DataTable component) | Table rendering | Already used in all list pages |
| Tailwind CSS | v4 | Styling | Project standard |
| Maatwebsite Excel | (installed) | Excel export | Already used for all module exports |
| Spatie Permission | (installed) | Role checking | HasRoles trait on User model |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| class-variance-authority | (installed) | StatusBadge variants | Add ticket status variants |
| lucide-vue-next | (installed) | Icons | Sidebar, action buttons, timeline |
| @vueuse/core | (installed) | useDebounceFn | useTableFilters composable |
| Wayfinder | v0 | Route generation | TypeScript route functions for ticket controllers |

### No New Dependencies
This phase requires zero new package installations. Every library needed is already installed and used in the codebase.

## Architecture Patterns

### Backend Structure
```
app/
├── Http/
│   ├── Controllers/
│   │   └── TicketController.php          # New: index, show, assign, transition, export
│   └── Requests/
│       └── Ticket/
│           ├── AssignTicketRequest.php    # New: department_id validation
│           └── TransitionTicketRequest.php # New: status + note validation
├── Exports/
│   └── TicketExport.php                  # New: Maatwebsite Excel export
├── Services/
│   ├── TicketService.php                 # Existing: create, transition, assignDepartment
│   └── DashboardService.php              # Modified: add ticket summary + dept performance methods
└── Models/
    ├── Ticket.php                        # Existing: add query scopes
    └── User.php                          # Modified: add department relationship + department_id to fillable
```

### Frontend Structure
```
resources/js/
├── pages/
│   └── tickets/
│       ├── Index.vue                     # New: DataTable list page
│       └── Show.vue                      # New: Ticket detail page
├── components/
│   ├── TicketTimeline.vue                # New: Vertical timeline component
│   └── dashboard/
│       ├── TicketSummaryCards.vue         # New: Ticket metric cards
│       └── DepartmentPerformance.vue     # New: Dept performance table
├── types/
│   └── ticket.ts                         # New: TicketData, TicketDetail, TicketSummary types
```

### Pattern 1: Controller with SORTABLE_COLUMNS + filtered query
**What:** Standard pattern for all list pages in the codebase.
**When to use:** TicketController.index()
**Example (from CctvRequestController):**
```php
private const SORTABLE_COLUMNS = ['tracking_number', 'status', 'created_at', ...];

public function index(Request $request): Response
{
    $filters = $request->only([...]);
    $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
        ? $request->input('sort') : 'created_at';
    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

    $tickets = Ticket::query()
        ->with(['department', 'ticketable', 'creator'])
        ->when(/* enforcer scope */)
        ->when(/* filters */)
        ->orderBy($sort, $direction)
        ->paginate(25)
        ->withQueryString();

    return Inertia::render('tickets/Index', [...]);
}
```

### Pattern 2: Enforcer Query Scoping
**What:** Enforcers only see tickets for their department. Scoped at query level.
**When to use:** TicketController.index() and TicketController.show()
**Key insight:** The User model needs a `department_id` FK (new migration). Enforcers are filtered by `$user->department_id`.
```php
// In TicketController.index():
$query = Ticket::query();
if ($user->hasRole('enforcer')) {
    $query->where('department_id', $user->department_id);
}
```

### Pattern 3: Role-Gated Data Serialization
**What:** Hide sensitive fields based on user role. Reporter phone is PII.
**When to use:** Ticket list and detail pages.
**Example:**
```php
// In controller: conditionally include reporter_phone
$canSeePhone = $user->hasAnyRole(['admin', 'operator']);

// When mapping data or in the Inertia response, omit reporter_phone for enforcer/viewer
```

### Pattern 4: DataTable + FilterBar + Mobile Card View
**What:** Established three-component pattern for all module list pages.
**When to use:** tickets/Index.vue
**Example (from cctv-requests/Index.vue):**
```vue
<FilterBar :filters="filterConfigs" :model-value="tableFilters.filters" ... />
<DataTable :columns="columns" :data="tickets.data" :sorting="sorting" ...>
    <template #card="{ item }">
        <!-- Mobile card markup -->
    </template>
</DataTable>
<DataTablePagination :pagination="pagination" ... />
```

### Pattern 5: Separate Show Page (Not Modal)
**What:** User decision -- ticket detail is a full page, not a dialog.
**When to use:** tickets/Show.vue at /tickets/{id}
**Note:** This is different from the CCTV Requests pattern which uses modals for view. The ticket detail has too much content (timeline, assignment controls, lifecycle buttons) for a modal.

### Pattern 6: DashboardService Method Pattern
**What:** Each dashboard widget has a dedicated method in DashboardService that accepts the standard $filters array.
**When to use:** Ticket summary cards and department performance metrics.
**Example (new methods):**
```php
public function getTicketSummary(array $filters): array
{
    // Count by status, calculate avg resolution time
    // Filter via morph relation to incident's barangay_id
}

public function getTicketsByDepartment(array $filters): Collection
{
    // Department-level ticket counts and avg resolution time
}
```

### Anti-Patterns to Avoid
- **Raw DB queries for ticket metrics:** Use Eloquent query builder with aggregates, not DB::raw() -- follow DashboardService patterns.
- **Client-side role filtering:** Never send reporter_phone to the frontend for enforcer/viewer and hide it with CSS. Filter at the PHP controller level.
- **N+1 queries on ticket list:** Always eager-load department, ticketable (morph), and creator relationships.
- **Inline validation in controllers:** Always use FormRequest classes (AssignTicketRequest, TransitionTicketRequest).

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Excel export | Custom CSV generator | Maatwebsite Excel (CctvRequestExport pattern) | Handles memory, streaming, formatting |
| Server-side filtering | Custom query string parser | Existing `filtered()` scope pattern + SORTABLE_COLUMNS | Consistent with all other modules |
| Role checking | Manual role string comparisons | Spatie `$user->hasRole()` / `$user->hasAnyRole()` | Already integrated, handles caching |
| Status badge styling | Custom status-to-color mapping | StatusBadge component with CVA variants | Centralized, consistent |
| Pagination | Custom offset/limit | Laravel `paginate()->withQueryString()` + DataTablePagination component | Handles all edge cases |
| Table filters | Custom debounced inputs | useTableFilters composable + FilterBar component | Debounce, URL sync, clear |

## Common Pitfalls

### Pitfall 1: Barangay Filter on Tickets (Polymorphic Join)
**What goes wrong:** Tickets don't have a direct barangay_id column. The barangay is on the ticketable (incident) record, accessed via the morph relation.
**Why it happens:** Dashboard filters include barangay_id, and ticket summary needs to respect it.
**How to avoid:** Use a `whereHas('ticketable', fn($q) => $q->where('barangay_id', $id))` subquery. Since all incident types have barangay_id, this works across the morph relation.
**Warning signs:** Empty ticket counts when barangay filter is active.

### Pitfall 2: Avg Resolution Time with Null Timestamps
**What goes wrong:** Division by zero or null results when calculating average resolution time.
**Why it happens:** Only resolved tickets have both assigned_at and resolved_at. Open/Assigned/InProgress tickets have null resolved_at.
**How to avoid:** Filter to only tickets where BOTH assigned_at and resolved_at are non-null. Use `->whereNotNull('assigned_at')->whereNotNull('resolved_at')` before averaging.
**Warning signs:** NaN or null displayed in the dashboard card.

### Pitfall 3: Enforcer Without Department Assignment
**What goes wrong:** Enforcer user has null department_id, sees zero tickets.
**Why it happens:** Admin hasn't assigned the enforcer to a department yet (new feature in this phase).
**How to avoid:** Handle gracefully -- show "You are not assigned to a department. Contact your admin." message when `$user->department_id` is null and user is enforcer.
**Warning signs:** Enforcer sees empty ticket list with no explanation.

### Pitfall 4: StatusBadge Missing Variants
**What goes wrong:** Ticket status "assigned" and "in_progress" show as fallback gray badges.
**Why it happens:** StatusBadge currently doesn't have variants for "assigned" and "in_progress".
**How to avoid:** Add `assigned` and `in_progress` variants to StatusBadge's CVA config and dotColors map.
**Warning signs:** Gray badges for assigned/in-progress statuses.

### Pitfall 5: Incident Type Label Resolution
**What goes wrong:** Ticket list shows raw morph type like "cctv_request" or "violation" instead of human-readable labels.
**Why it happens:** ticketable_type stores the morph alias, not a display name.
**How to avoid:** Map morph types to labels: `cctv_request -> "CCTV Request"`, `violation -> "Violation"`, etc. Do this server-side in the controller or add a computed accessor on the Ticket model.
**Warning signs:** Underscore-separated strings in the Incident Type column.

### Pitfall 6: Migration Column Preservation
**What goes wrong:** Adding department_id to users table drops existing column attributes.
**Why it happens:** Laravel 12 migration gotcha -- modifying a column requires all attributes to be redeclared.
**How to avoid:** Use a separate `Schema::table` migration that only adds the new column. Don't modify existing columns in the same migration.
**Warning signs:** Existing user columns lose their constraints.

## Code Examples

### TicketController.index() -- Server-Side Filtering
```php
// Source: Pattern from CctvRequestController + project conventions
private const SORTABLE_COLUMNS = [
    'tracking_number', 'status', 'created_at',
];

public function index(Request $request): Response
{
    $user = $request->user();
    $filters = $request->only(['search', 'status', 'department_id', 'date_from', 'date_to', 'incident_type']);

    $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
        ? $request->input('sort') : 'created_at';
    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

    $query = Ticket::query()
        ->with(['department:id,name,abbreviation', 'ticketable', 'creator:id,name'])
        ->when($user->hasRole('enforcer'), fn ($q) => $q->where('department_id', $user->department_id))
        ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('tracking_number', 'like', "%{$s}%"))
        ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
        ->when($filters['department_id'] ?? null, fn ($q, $d) => $q->where('department_id', $d))
        ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
        ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
        ->when($filters['incident_type'] ?? null, fn ($q, $t) => $q->where('ticketable_type', $t))
        ->orderBy($sort, $direction)
        ->paginate(25)
        ->withQueryString();

    // Hide reporter_phone from enforcer/viewer
    $canSeePhone = $user->hasAnyRole(['admin', 'operator']);

    return Inertia::render('tickets/Index', [
        'tickets' => $query,
        'filters' => $filters,
        'canSeePhone' => $canSeePhone,
        'departments' => Department::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        'statuses' => collect(TicketStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => ucwords(str_replace('_', ' ', $s->value))]),
        'incidentTypes' => $this->getIncidentTypeOptions(),
    ]);
}
```

### TicketExport -- Maatwebsite Excel Pattern
```php
// Source: CctvRequestExport pattern
class TicketExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        public array $filters = [],
        public ?int $departmentId = null, // enforcer scoping
    ) {}

    public function query(): Builder
    {
        return Ticket::query()
            ->with(['department', 'ticketable', 'creator'])
            ->when($this->departmentId, fn ($q, $id) => $q->where('department_id', $id))
            // apply filters...
            ->orderBy('created_at', 'desc');
    }

    public function headings(): array
    {
        return ['Tracking #', 'Status', 'Incident Type', 'Department', 'Reporter Name', 'Created At', 'Assigned At', 'Resolved At'];
    }

    public function map(mixed $row): array
    {
        return [
            $row->tracking_number,
            ucwords(str_replace('_', ' ', $row->status->value)),
            $this->incidentTypeLabel($row->ticketable_type),
            $row->department?->name,
            $row->reporter_name,
            $row->created_at?->format('m/d/Y'),
            $row->assigned_at?->format('m/d/Y H:i'),
            $row->resolved_at?->format('m/d/Y H:i'),
        ];
    }
}
```

### DashboardService -- Ticket Summary
```php
// Source: DashboardService.getModuleCounts() pattern
public function getTicketSummary(array $filters): array
{
    $baseQuery = Ticket::query()
        ->when($filters['barangay_id'] ?? null, fn ($q, $id) =>
            $q->whereHasMorph('ticketable', '*', fn ($q) => $q->where('barangay_id', $id))
        );

    // Apply year/month filter via created_at on tickets
    $dateFiltered = (clone $baseQuery)
        ->whereYear('created_at', $filters['year'])
        ->when($filters['month'] ?? null, fn ($q, $m) => $q->whereMonth('created_at', $m));

    $open = (clone $dateFiltered)->where('status', TicketStatus::Open)->count();
    $assigned = (clone $dateFiltered)->where('status', TicketStatus::Assigned)->count();
    $inProgress = (clone $dateFiltered)->where('status', TicketStatus::InProgress)->count();

    $avgResolution = (clone $dateFiltered)
        ->whereNotNull('assigned_at')
        ->whereNotNull('resolved_at')
        ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, assigned_at, resolved_at)) as avg_hours')
        ->value('avg_hours');

    return [
        'open' => $open,
        'assigned' => $assigned,
        'in_progress' => $inProgress,
        'avg_resolution_hours' => round((float) ($avgResolution ?? 0), 1),
    ];
}
```

### StatusBadge -- New Variants Needed
```typescript
// Add to StatusBadge.vue statusBadgeVariants.variants.status:
assigned: 'bg-purple-100 text-purple-700',
in_progress: 'bg-blue-100 text-blue-700',

// Add to dotColors:
assigned: 'bg-purple-600',
in_progress: 'bg-blue-600',
```

### TicketTimeline Component Pattern
```vue
<!-- New component: resources/js/components/TicketTimeline.vue -->
<script setup lang="ts">
type TimelineEntry = {
    id: number;
    from_status: string | null;
    to_status: string;
    note: string | null;
    changed_by_name: string;
    created_at: string;
};

defineProps<{
    entries: TimelineEntry[];
}>();
</script>

<template>
    <div class="relative space-y-0">
        <!-- Vertical line -->
        <div class="absolute left-3 top-2 bottom-2 w-0.5 bg-border" />

        <div v-for="entry in entries" :key="entry.id" class="relative flex gap-4 pb-6 last:pb-0">
            <!-- Dot -->
            <div class="relative z-10 mt-1.5 flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-background bg-muted">
                <div class="size-2 rounded-full bg-foreground" />
            </div>
            <!-- Content -->
            <div class="min-w-0 flex-1">
                <StatusBadge :status="entry.to_status" />
                <p v-if="entry.note" class="mt-1 text-sm text-foreground">{{ entry.note }}</p>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    {{ entry.changed_by_name }} -- {{ formatDateTime(entry.created_at) }}
                </p>
            </div>
        </div>
    </div>
</template>
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Modal-based detail views | Full page detail for tickets | Phase 18 decision | Accommodates timeline + assignment controls |
| No department-user mapping | department_id FK on users | Phase 18 | Enables enforcer ticket scoping |
| Module-only dashboard | Dashboard + ticket metrics | Phase 18 | Adds ticket widget row above existing charts |

**Existing vs. new:**
- TicketService is fully built (Phase 16) -- this phase only adds UI layer
- All export infrastructure exists (Maatwebsite Excel) -- just need new TicketExport class
- DataTable/FilterBar/StatusBadge components exist -- extend with ticket-specific config

## Open Questions

1. **SQLite compatibility for TIMESTAMPDIFF**
   - What we know: DashboardService uses DB-agnostic helpers (yearExpression, monthExpression) for SQLite test compatibility
   - What's unclear: TIMESTAMPDIFF is MySQL-specific. Tests run on SQLite.
   - Recommendation: Use a DB-agnostic approach for avg resolution time calculation. Either use PHP-level calculation with `$collection->avg()` after fetching, or add a conditional helper like the existing `yearExpression()` pattern. For SQLite: `(julianday(resolved_at) - julianday(assigned_at)) * 24`.

2. **Ticket filtering by incident type -- morph alias or human label?**
   - What we know: ticketable_type stores morph aliases like "violation", "cctv_request"
   - What's unclear: Should the incident type filter dropdown use morph aliases as values?
   - Recommendation: Yes, use morph aliases as values in the dropdown (they map 1:1 to database). Display human labels in the options: `{ value: 'cctv_request', label: 'CCTV Request' }`.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` (Pest runs on PHPUnit) |
| Quick run command | `php artisan test --compact --filter=TicketController` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| TKUI-01 | Ticket list with filters renders for operator | feature | `php artisan test --compact --filter=TicketControllerTest` | No -- Wave 0 |
| TKUI-01 | Enforcer sees only department tickets | feature | `php artisan test --compact --filter=TicketControllerTest` | No -- Wave 0 |
| TKUI-02 | Ticket detail page shows ticket + timeline | feature | `php artisan test --compact --filter=TicketControllerTest` | No -- Wave 0 |
| ASGN-02 | Assign department transitions ticket | feature | `php artisan test --compact --filter=TicketControllerTest` | No -- Wave 0 |
| ASGN-03 | Transition to In Progress works for enforcer | feature | `php artisan test --compact --filter=TicketControllerTest` | No -- Wave 0 |
| ASGN-04 | Resolve with notes works, without notes fails | feature | `php artisan test --compact --filter=TicketControllerTest` | No -- Wave 0 |
| TKUI-03 | Export returns xlsx download | feature | `php artisan test --compact --filter=TicketControllerTest` | No -- Wave 0 |
| TKUI-04 | Dashboard includes ticket summary data | feature | `php artisan test --compact --filter=DashboardTest` | No -- Wave 0 |
| ASGN-05 | Dashboard includes department performance | feature | `php artisan test --compact --filter=DashboardTest` | No -- Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=TicketController`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/TicketControllerTest.php` -- covers TKUI-01, TKUI-02, TKUI-03, ASGN-02, ASGN-03, ASGN-04
- [ ] `tests/Feature/DashboardTicketTest.php` -- covers TKUI-04, ASGN-05
- [ ] Existing `tests/Feature/TicketServiceTest.php` covers backend logic -- no gap there

## Sources

### Primary (HIGH confidence)
- `app/Services/TicketService.php` -- Phase 16 backend, all lifecycle methods verified
- `app/Models/Ticket.php` -- Model structure, relationships, fillable fields verified
- `app/Enums/TicketStatus.php` -- Status values and transition rules verified
- `app/Http/Controllers/CctvRequestController.php` -- SORTABLE_COLUMNS + filtered query pattern
- `app/Exports/CctvRequestExport.php` -- Maatwebsite Excel export pattern
- `resources/js/pages/modules/cctv-requests/Index.vue` -- DataTable + FilterBar + card slot pattern
- `resources/js/components/StatusBadge.vue` -- CVA variants, existing statuses
- `resources/js/components/dashboard/SummaryCards.vue` -- Dashboard card pattern
- `app/Services/DashboardService.php` -- Filter application, metric aggregation patterns
- `app/Http/Controllers/DashboardController.php` -- Dashboard data flow with enforcer branch
- `app/Http/Controllers/Admin/UserController.php` -- User management (where department_id needs adding)
- `resources/js/components/AppSidebar.vue` -- Sidebar nav configuration
- `app/Http/Middleware/HandleInertiaRequests.php` -- Shared props pattern
- `database/migrations/2026_03_16_000001_create_tickets_table.php` -- Ticket schema verified
- `resources/js/composables/useTableFilters.ts` -- Filter composable pattern

### Secondary (MEDIUM confidence)
- Vertical timeline component design -- based on common Tailwind CSS patterns, no existing codebase reference
- SQLite TIMESTAMPDIFF alternative -- based on SQLite documentation for julianday()

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries already installed and used in the codebase
- Architecture: HIGH -- every pattern has an existing codebase reference
- Pitfalls: HIGH -- identified from actual codebase analysis (morph relations, null timestamps, missing badge variants)
- Validation: HIGH -- test patterns established from Phase 16 TicketServiceTest

**Research date:** 2026-03-16
**Valid until:** 2026-04-16 (stable codebase, no external dependencies changing)
