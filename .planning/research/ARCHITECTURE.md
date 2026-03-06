# Architecture Research

**Domain:** Multi-module government incident monitoring system (Laravel + Inertia + Vue)
**Researched:** 2026-03-07
**Confidence:** HIGH

## Standard Architecture

### System Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                     Browser (SPA Shell)                         │
│  Vue 3 + Inertia.js 2 + shadcn-vue + TanStack Table + Chart.js │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐        │
│  │ Pages/   │  │ Shared   │  │ Compos-  │  │ Layouts/ │        │
│  │ Module/* │  │ Comps    │  │ ables    │  │ App/Auth │        │
│  └────┬─────┘  └────┬─────┘  └────┬─────┘  └────┬─────┘        │
│       └──────────────┴─────────────┴─────────────┘              │
│                      Wayfinder (route TS)                       │
├─────────────────────────────────────────────────────────────────┤
│                    Inertia Protocol (HTTP)                      │
├─────────────────────────────────────────────────────────────────┤
│                     Laravel 12 Backend                          │
│  ┌────────────┐  ┌────────────┐  ┌────────────┐                │
│  │ Controllers│  │ Services   │  │ Policies   │                │
│  │ (per mod.) │  │ (shared)   │  │ (per model)│                │
│  └─────┬──────┘  └─────┬──────┘  └─────┬──────┘                │
│        │               │               │                       │
│  ┌─────┴──────┐  ┌─────┴──────┐  ┌─────┴──────┐               │
│  │ FormReqs   │  │ Resources  │  │ Observers  │               │
│  │ (validate) │  │ (transform)│  │ (hooks)    │               │
│  └────────────┘  └────────────┘  └────────────┘               │
├─────────────────────────────────────────────────────────────────┤
│  ┌────────────┐  ┌────────────┐  ┌────────────┐               │
│  │ Eloquent   │  │ Permission │  │ ActivityLog│               │
│  │ Models     │  │ (Spatie)   │  │ (Spatie)   │               │
│  └─────┬──────┘  └────────────┘  └────────────┘               │
├────────┴────────────────────────────────────────────────────────┤
│                     MySQL 8 (InnoDB)                            │
│  barangays │ operators │ users │ cctv_requests │ violations    │
│  accidents │ apprehensions │ waste_disposals │ electrical_...  │
│  activity_log │ roles │ permissions │ sessions                 │
├─────────────────────────────────────────────────────────────────┤
│                  File Storage (local disk)                      │
│  storage/app/public/{module}/{year}/{month}/                   │
└─────────────────────────────────────────────────────────────────┘
```

### Component Responsibilities

| Component | Responsibility | Typical Implementation |
|-----------|----------------|------------------------|
| **Module Controller** | CRUD + module-specific actions (approve, close) | One resource controller per module. Inertia::render() responses. |
| **FormRequest** | Input validation + authorization check | One Store + one Update request per module. Array-based rules. |
| **Eloquent Model** | Data access, relationships, scopes | One model per table. Relationships to barangay, operator, user. |
| **API Resource** | Shape data for frontend consumption | One resource per model. Controls which fields the frontend sees. |
| **Policy** | Authorization logic | One policy per model. Ownership + role checks. |
| **DocumentNumberService** | Auto-generate MMDDYY-####[-SUFFIX] | Singleton service. Transaction + row lock for concurrency safety. |
| **ReportExportService** | Generate Excel/Word files from query results | PhpSpreadsheet for Excel. PhpWord for formatted Word docs. |
| **DashboardStatsService** | Aggregate statistics across all modules | Cached query results. Accepts year/month/barangay filters. |
| **Observer** | Side effects on model events | Audit log enrichment, cleanup triggers. Spatie handles most logging. |
| **Vue Page** | Full-page component rendered by Inertia | Index (table), Create (form), Edit (form), Show (detail). |
| **DataTable Component** | Reusable table with sort/filter/paginate | TanStack Table wrapper. Server-side pagination via Inertia. |
| **Form Components** | Reusable inputs with validation display | TextInput, SelectInput, DateInput, FileUpload, etc. |
| **Chart Components** | Dashboard visualizations | Chart.js wrappers: BarChart, DoughnutChart, LineChart. |
| **Composables** | Shared reactive logic | useFilters (URL-synced), usePermissions (role checks), useDocumentNumber. |

## Recommended Project Structure

### Backend (Laravel)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                    # Existing Fortify auth controllers
│   │   ├── Settings/                # Existing settings controllers
│   │   ├── CctvRequestController.php
│   │   ├── ViolationController.php  # Handles both with-OVR and without-OVR
│   │   ├── AccidentController.php
│   │   ├── ApprehensionController.php
│   │   ├── WasteDisposalController.php
│   │   ├── ElectricalController.php
│   │   ├── DashboardController.php
│   │   ├── ReportController.php
│   │   ├── UserController.php       # Admin only
│   │   ├── OperatorController.php   # Admin only
│   │   └── BarangayController.php   # Admin only
│   ├── Middleware/
│   │   ├── HandleAppearance.php     # Existing
│   │   ├── HandleInertiaRequests.php # Existing — extend to share roles/permissions
│   │   ├── RoleMiddleware.php       # NEW: wraps spatie role check
│   │   └── CheckActiveUser.php      # NEW: blocks deactivated users
│   └── Requests/
│       ├── Settings/                # Existing
│       ├── CctvRequest/
│       │   ├── StoreCctvRequestRequest.php
│       │   └── UpdateCctvRequestRequest.php
│       ├── Violation/
│       │   ├── StoreViolationRequest.php
│       │   └── UpdateViolationRequest.php
│       └── ... (one pair per module)
├── Models/
│   ├── User.php                     # Existing — add HasRoles trait, operator relationship
│   ├── Operator.php
│   ├── Barangay.php
│   ├── CctvRequest.php
│   ├── Violation.php
│   ├── Accident.php
│   ├── Apprehension.php
│   ├── WasteDisposal.php
│   └── ElectricalIncident.php
├── Services/
│   ├── DocumentNumberService.php    # Shared document numbering
│   ├── ReportExportService.php      # Excel/Word generation
│   └── DashboardStatsService.php    # Dashboard aggregation queries
├── Policies/
│   ├── CctvRequestPolicy.php
│   ├── ViolationPolicy.php
│   └── ... (one per model)
├── Observers/
│   └── CctvRequestObserver.php      # Status transition side effects
├── Exports/                         # Export class per module
│   ├── CctvRequestsExport.php
│   └── ViolationsExport.php
├── Concerns/                        # Existing: shared traits
│   ├── PasswordValidationRules.php
│   └── ProfileValidationRules.php
├── Actions/                         # Existing: Fortify actions
│   └── Fortify/
└── Providers/
    ├── AppServiceProvider.php       # Existing
    └── FortifyServiceProvider.php   # Existing

database/
├── migrations/
│   ├── xxxx_create_barangays_table.php
│   ├── xxxx_create_operators_table.php
│   ├── xxxx_add_fields_to_users_table.php  # username, role, operator_id, is_active
│   ├── xxxx_create_cctv_requests_table.php
│   ├── xxxx_create_violations_table.php
│   ├── xxxx_create_accidents_table.php
│   ├── xxxx_create_apprehensions_table.php
│   ├── xxxx_create_waste_disposals_table.php
│   ├── xxxx_create_electrical_incidents_table.php
│   └── xxxx_create_permission_tables.php    # Spatie migration
├── factories/
│   ├── UserFactory.php              # Existing — extend for roles
│   ├── OperatorFactory.php
│   ├── BarangayFactory.php
│   ├── CctvRequestFactory.php
│   └── ... (one per model)
└── seeders/
    ├── DatabaseSeeder.php
    ├── BarangaySeeder.php           # 18 barangays
    ├── OperatorSeeder.php           # Sample operators
    ├── RoleSeeder.php               # admin, operator, enforcer
    └── UserSeeder.php               # Default admin user
```

### Frontend (Vue 3 + Inertia)

```
resources/js/
├── app.ts                           # Existing: Inertia app bootstrap
├── ssr.ts                           # Existing: SSR entry
├── pages/
│   ├── auth/                        # Existing auth pages
│   ├── settings/                    # Existing settings pages
│   ├── Dashboard.vue                # Existing (replace with full analytics)
│   ├── requests/
│   │   ├── Index.vue                # DataTable + filters
│   │   ├── Create.vue               # Form with auto doc number
│   │   ├── Edit.vue                 # Edit form
│   │   └── Show.vue                 # Detail + approval workflow
│   ├── violations/
│   │   ├── with-ovr/
│   │   │   ├── Index.vue
│   │   │   ├── Create.vue
│   │   │   └── Show.vue
│   │   └── without-ovr/
│   │       ├── Index.vue
│   │       ├── Create.vue
│   │       └── Show.vue
│   ├── accidents/
│   │   ├── Index.vue
│   │   ├── Create.vue
│   │   └── Show.vue
│   ├── apprehensions/
│   │   ├── Index.vue
│   │   ├── Create.vue
│   │   └── Show.vue
│   ├── waste-disposal/
│   │   ├── Index.vue
│   │   ├── Create.vue
│   │   └── Show.vue
│   ├── electrical/
│   │   ├── Index.vue
│   │   └── Create.vue
│   ├── reports/
│   │   └── Index.vue                # Filter + export controls
│   ├── operators/
│   │   ├── Index.vue
│   │   └── Form.vue                 # Create/Edit shared form
│   └── users/
│       ├── Index.vue
│       └── Form.vue
├── components/
│   ├── ui/                          # Existing: shadcn-vue primitives
│   ├── forms/                       # NEW: domain form components
│   │   ├── TextInput.vue
│   │   ├── SelectInput.vue
│   │   ├── DateInput.vue
│   │   ├── TimeInput.vue
│   │   ├── TextareaInput.vue
│   │   ├── FileUpload.vue           # Photo upload with preview
│   │   └── FormSection.vue          # Grouped fieldset
│   ├── tables/                      # NEW: data table components
│   │   ├── DataTable.vue            # TanStack Table wrapper
│   │   ├── TableFilters.vue         # Filter bar
│   │   └── ColumnHeader.vue         # Sortable header
│   ├── charts/                      # NEW: chart wrappers
│   │   ├── BarChart.vue
│   │   ├── DoughnutChart.vue
│   │   └── LineChart.vue
│   ├── AppHeader.vue                # Existing
│   ├── AppSidebar.vue               # Existing — extend with module nav
│   └── ... (other existing components)
├── composables/
│   ├── useAppearance.ts             # Existing
│   ├── useCurrentUrl.ts             # Existing
│   ├── useInitials.ts               # Existing
│   ├── useTwoFactorAuth.ts          # Existing
│   ├── useFilters.ts                # NEW: URL-synced filter state for tables
│   ├── usePermissions.ts            # NEW: role/permission checks in templates
│   └── useDocumentNumber.ts         # NEW: doc number formatting helper
├── layouts/
│   ├── AppLayout.vue                # Existing
│   ├── AuthLayout.vue               # Existing
│   └── app/
│       ├── AppHeaderLayout.vue      # Existing
│       └── AppSidebarLayout.vue     # Existing
├── types/
│   ├── index.ts                     # Existing — extend with module types
│   ├── auth.ts                      # Existing
│   ├── models.ts                    # NEW: TypeScript interfaces for all models
│   └── filters.ts                   # NEW: filter state types
├── actions/                         # Wayfinder-generated (auto)
├── routes/                          # Wayfinder-generated (auto)
└── wayfinder/                       # Wayfinder internals (auto)
```

### Structure Rationale

- **Controllers flat, not nested by module:** 7 modules with 1 controller each does not justify subdirectories. Flat structure keeps imports simple and matches existing Settings/ pattern only where domain grouping is justified (settings is 3 controllers sharing a layout concern).
- **Services/ for cross-cutting logic:** DocumentNumberService, ReportExportService, and DashboardStatsService contain business logic reused across controllers. These are not controller-specific, so they belong in a shared location.
- **FormRequest pairs (Store + Update):** Each module needs separate create/update validation because required fields differ (e.g., doc_number is auto-generated on create but read-only on update).
- **pages/ organized by module with lowercase:** Matches existing `auth/`, `settings/` naming convention in the codebase. Violations split into sub-paths because they share a model but have different views and routes.
- **components/forms, tables, charts:** Domain-specific shared components live here. The existing `ui/` directory holds shadcn-vue primitives that should not be mixed with application-level components.
- **composables/ for reusable reactive logic:** Follows existing pattern (useAppearance, useTwoFactorAuth). New composables handle cross-module concerns like filter state and permissions.

## Architectural Patterns

### Pattern 1: Module Controller with Server-Side Filtering

**What:** Each module follows a resource controller pattern where the `index` method accepts filter parameters, applies query scopes, paginates results, and returns an Inertia page with both data and active filters.

**When to use:** Every module index page. This is the primary pattern for the entire application.

**Trade-offs:** Server-side filtering means every filter change is a page request (Inertia handles this smoothly with partial reloads), but it ensures filters work correctly with pagination and exports always match what the user sees. The alternative (client-side filtering via TanStack Table's built-in filtering) breaks down when datasets exceed one page.

**Example:**
```php
// CctvRequestController.php
public function index(Request $request): Response
{
    $filters = $request->only(['date_from', 'date_to', 'result', 'case_type', 'barangay_id', 'operator_id']);

    $requests = CctvRequest::query()
        ->with(['barangay', 'operator', 'creator'])
        ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->where('received_date', '>=', $v))
        ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->where('received_date', '<=', $v))
        ->when($filters['result'] ?? null, fn ($q, $v) => $q->where('result', $v))
        ->when($filters['case_type'] ?? null, fn ($q, $v) => $q->where('case_type', $v))
        ->when($filters['barangay_id'] ?? null, fn ($q, $v) => $q->where('barangay_id', $v))
        ->latest('received_date')
        ->paginate(25)
        ->withQueryString();

    return Inertia::render('requests/Index', [
        'requests' => CctvRequestResource::collection($requests),
        'filters' => $filters,
        'barangays' => Barangay::active()->pluck('name', 'id'),
        'operators' => Operator::active()->pluck('full_name', 'id'),
    ]);
}
```

### Pattern 2: Shared Service for Cross-Module Logic

**What:** Business logic that spans multiple modules (document numbering, report export, dashboard stats) lives in dedicated service classes injected via Laravel's container.

**When to use:** When logic is reused across 2+ controllers, or when logic is complex enough to warrant its own test suite separate from controller tests.

**Trade-offs:** Adds a layer of indirection, but the document number generation is used by 6+ modules and the report export by all modules. Without this, you get duplicated logic that drifts apart.

**Example:**
```php
// DocumentNumberService.php
class DocumentNumberService
{
    public function generate(string $modelClass, string $dateField, string $date, string $suffix = ''): string
    {
        return DB::transaction(function () use ($modelClass, $dateField, $date, $suffix) {
            $datePart = Carbon::parse($date)->format('mdY');
            $count = $modelClass::whereDate($dateField, $date)->lockForUpdate()->count();
            $seq = str_pad($count + 1, 4, '0', STR_PAD_LEFT);

            return "{$datePart}-{$seq}" . ($suffix ? "-{$suffix}" : '');
        });
    }
}
```

### Pattern 3: Inertia Shared Data for Auth Context

**What:** The HandleInertiaRequests middleware shares authentication context (user, roles, permissions, flash messages) with every page via `$page.props`. Frontend composables then expose role checks without redundant API calls.

**When to use:** Always. This is the Inertia-native way to share cross-cutting data.

**Trade-offs:** Slightly increases every response payload, but the data is small (user object + role string + flash). The alternative (fetching auth state separately) creates race conditions and defeats Inertia's single-response model.

**Example:**
```php
// HandleInertiaRequests.php — extend the existing middleware
public function share(Request $request): array
{
    return [
        ...parent::share($request),
        'auth' => [
            'user' => $request->user() ? [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'role' => $request->user()->getRoleNames()->first(),
            ] : null,
        ],
        'flash' => [
            'success' => $request->session()->get('success'),
            'error' => $request->session()->get('error'),
        ],
    ];
}
```

### Pattern 4: Policy-Based Authorization

**What:** Each Eloquent model has a corresponding Policy class that defines who can view, create, update, and delete records. Controllers call `$this->authorize()` or use `can` middleware. The frontend never makes authorization decisions.

**When to use:** Every controller action that modifies data or restricts access.

**Trade-offs:** Policies add boilerplate for simple cases, but they centralize authorization logic, making it auditable (important for a government system) and testable independently of controllers.

## Data Flow

### Request Flow (Inertia Page Load)

```
User clicks sidebar link or submits form
    |
    v
Inertia Router (client-side)
    | Sends GET/POST/PUT/DELETE with X-Inertia header
    v
Laravel Router (routes/web.php)
    | Matches route, applies middleware stack
    v
Middleware Chain
    | auth -> CheckActiveUser -> RoleMiddleware -> HandleInertiaRequests
    v
Controller Method
    | Calls $this->authorize() via Policy
    | Validates input via FormRequest (on store/update)
    | Calls Service if needed (DocumentNumberService, etc.)
    v
Eloquent Model / Query Builder
    | Executes SQL via MySQL
    | Spatie ActivityLog auto-records changes
    v
API Resource (transforms model to array)
    |
    v
Inertia::render('Module/Page', [...props])
    | Returns JSON (partial reload) or full HTML (first load)
    v
Vue Component receives props, renders UI
```

### Photo Upload Flow

```
User selects file(s) in FileUpload component
    |
    v
Client-side preview (FileReader API, immediate feedback)
    |
    v
Inertia form.post() with multipart/form-data
    |
    v
FormRequest validates MIME type + size (max 10MB)
    |
    v
Controller stores via Storage::disk('public')->putFile()
    | Path: {module}/{year}/{month}/{hash}.{ext}
    v
Model stores relative path in photo_* column
    |
    v
Frontend displays via /storage/{path} URL
```

### Report Export Flow

```
User sets filters on Reports page, clicks "Export Excel"
    |
    v
Controller receives filter params + export type
    |
    v
Applies same filter logic as module index (shared query scopes)
    |
    v
ReportExportService builds Spreadsheet/Word document
    |
    v
Returns BinaryFileResponse (streamed download)
    | File is NOT stored permanently — generated on demand
```

### Dashboard Data Flow

```
DashboardController::index()
    |
    v
DashboardStatsService
    | Accepts year, month, barangay_id filters
    | Runs aggregate queries across all module tables
    | Groups by time period, type, barangay, operator
    v
Returns stats array to Inertia::render('Dashboard')
    |
    v
Vue Dashboard page distributes data to chart components
    | Summary Cards: total counts per module
    | Bar/Doughnut/Line Charts: trend + breakdown data
    | Tables: barangay heatmap, operator performance
```

### Key Data Flows

1. **Incident Logging Flow:** Operator fills form -> FormRequest validates -> DocumentNumberService generates doc number -> Model created -> ActivityLog records -> Redirect to Index with success flash.

2. **CCTV Request Approval Flow:** Operator creates request (status: open) -> Reviews footage, sets result -> If POSITIVE: status changes to for_approval -> Admin reviews, enters CSP number -> Status: approved -> Admin marks released -> Status: closed. If NEGATIVE: open -> closed directly.

3. **Filter + Pagination Flow:** User changes filter dropdown -> useFilters composable updates URL query string -> Inertia.reload() with new params -> Controller applies filters to query -> Returns paginated results -> DataTable re-renders with new data. URL is bookmarkable with active filters.

## Scaling Considerations

| Scale | Architecture Adjustments |
|-------|--------------------------|
| 0-50 users (current target) | Monolith is perfect. Single server (2GB RAM, 20GB disk). No caching layer needed. MySQL handles all queries directly. |
| 50-200 users | Add query caching for dashboard stats (5-minute TTL). Add database indexes on date + status columns (already specified in schema). Consider MySQL query cache or Redis for session storage. |
| 200+ users | Unlikely for this government division. If needed: move file storage to S3, add Redis for caching, add queue worker for report generation. |

### Scaling Priorities

1. **First bottleneck: Dashboard aggregate queries.** When tables grow beyond 100K rows, the DashboardStatsService queries (which scan multiple tables with GROUP BY) will slow down. Mitigation: cache results with a 5-minute TTL, invalidated on write. This is cheap to add later and not needed at launch.

2. **Second bottleneck: Report generation.** Large Excel exports (10K+ rows with formatting) can take 10+ seconds and consume significant memory. Mitigation: queue report generation as a background job, notify user when ready. Defer this until export times actually become a problem.

3. **Photo storage disk space.** With 14+ operators uploading 10MB photos daily across 7 modules, storage grows ~1-2GB/month. The 20GB minimum spec gives about 10 months of runway. Monitor and expand disk or move to S3 when approaching 80% capacity.

## Anti-Patterns

### Anti-Pattern 1: Client-Side Role Enforcement

**What people do:** Hide buttons and routes in Vue based on `$page.props.auth.role`, assuming that prevents unauthorized access.
**Why it's wrong:** Any user can craft HTTP requests directly. A government system with audit requirements cannot rely on UI hiding for security.
**Do this instead:** Every controller action must call `$this->authorize()` via a Policy. The frontend can use role data to improve UX (hide irrelevant buttons), but never as the sole access control mechanism.

### Anti-Pattern 2: Fat Controllers with Duplicated Filter Logic

**What people do:** Copy-paste the same 20-line filter/sort/paginate logic into every module's index method.
**Why it's wrong:** When filter behavior needs to change (e.g., adding date range validation), you must update 7+ controllers. Bugs creep in when one gets missed.
**Do this instead:** Use Eloquent query scopes on models for common filters (e.g., `scopeFilterByDateRange`, `scopeFilterByBarangay`). The controller stays thin: `Model::query()->filterByDateRange(...)->filterByBarangay(...)->paginate()`. Alternatively, create a shared `FilterService` or use the `spatie/laravel-query-builder` package, but simple scopes are sufficient for this project's filter complexity.

### Anti-Pattern 3: Storing Document Numbers Client-Side

**What people do:** Generate the document number in JavaScript and send it with the form.
**Why it's wrong:** Two operators submitting simultaneously can generate the same number. The MMDDYY-#### format requires a database-level lock to guarantee uniqueness.
**Do this instead:** Generate document numbers exclusively server-side in `DocumentNumberService` within a database transaction using `lockForUpdate()`. The client never sees or sends the document number -- it is generated during the store action.

### Anti-Pattern 4: Single Giant Controller for All Violations

**What people do:** Route all violation types (with OVR, without OVR) through a single controller with branching logic everywhere.
**Why it's wrong:** The with-OVR and without-OVR variants have different required fields, different form layouts, different validation rules, and different views. Cramming them together makes the controller bloated and testing harder.
**Do this instead:** Use a single `ViolationController` but with separate route groups and method logic gated by the `has_ovr` flag. The model is shared (same `violations` table), but the controller can branch cleanly at the route level: `violations/with-ovr` vs `violations/without-ovr`. Separate Create/Index views per variant. This is the approach the dev spec already recommends.

### Anti-Pattern 5: Deleting Photos on Record Edit

**What people do:** Allow users to replace or delete photo evidence when editing a record.
**Why it's wrong:** The spec explicitly states photos are non-deletable after submission for audit trail purposes. Government incident records must maintain evidence integrity.
**Do this instead:** Once a photo is attached and the record is saved, the photo field becomes read-only. New photos can be added (if the module supports multiple photos), but existing photos cannot be removed or replaced. Enforce this in the UpdateFormRequest by excluding photo fields, and in the Policy by checking if the record already has photos.

## Integration Points

### External Services

| Service | Integration Pattern | Notes |
|---------|---------------------|-------|
| File Storage (local) | Laravel Storage facade, `public` disk | Symlinked via `php artisan storage:link`. Path convention: `{module}/{year}/{month}/`. |
| Spatie Permission | `HasRoles` trait on User model, `role` middleware | 3 roles: admin, operator, enforcer. No granular permissions needed in v1 -- role-based is sufficient. |
| Spatie ActivityLog | `LogsActivity` trait on all module models | Auto-logs create/update/delete with changed attributes. No custom code needed per model. |
| PhpSpreadsheet | Direct library usage in ReportExportService | Stream response, not stored. Formatting matches existing Excel templates. |
| PhpWord | Direct library usage in ReportExportService | Monthly Accommodation Report format. Header with city logo. |
| Chart.js (via vue-chartjs) | Vue component wrappers | Data passed as Inertia props from DashboardStatsService. No client-side data fetching. |
| TanStack Table | Vue adapter (@tanstack/vue-table) | Server-side pagination + sorting. Client-side column visibility toggling. |

### Internal Boundaries

| Boundary | Communication | Notes |
|----------|---------------|-------|
| Auth (Fortify) <-> App Modules | Session middleware, shared user context | Fortify handles login/2FA/password. App modules consume `auth()->user()`. Do not modify Fortify flow. |
| Module Controllers <-> DocumentNumberService | Direct injection (constructor DI) | All 6+ modules call the same service. Service is stateless. |
| Module Controllers <-> ReportExportService | Direct injection | Controllers pass filter params + query results. Service builds the file. |
| DashboardController <-> All Module Models | Via DashboardStatsService | Service runs read-only aggregate queries across all tables. No writes. |
| Vue Pages <-> Shared Components | Props/events | DataTable, FileUpload, FormSection are configured via props. No global state. |
| Vue Pages <-> Composables | Composition API imports | useFilters manages URL query state. usePermissions wraps `$page.props.auth.role`. |
| Sidebar Navigation <-> Route System | Wayfinder-generated routes | Sidebar links use Wayfinder route functions. Active state determined by current URL. |

## Build Order (Dependencies)

The following order reflects technical dependencies -- each layer depends on the one above it being complete.

```
Phase 1: Foundation (no dependencies)
    ├── Database migrations (all tables)
    ├── Seeders (barangays, operators, roles, admin user)
    ├── User model extensions (roles, operator relationship)
    ├── Role middleware + CheckActiveUser middleware
    ├── HandleInertiaRequests shared data (auth context, flash)
    └── AppLayout sidebar navigation (module links)
        │
Phase 2: Shared Components (depends on Phase 1)
    ├── Form components (TextInput, SelectInput, DateInput, FileUpload, etc.)
    ├── DataTable component (TanStack Table wrapper)
    ├── TableFilters component
    ├── useFilters composable
    ├── usePermissions composable
    └── DocumentNumberService
        │
Phase 3: First Module - CCTV Requests (depends on Phase 2)
    ├── CctvRequest model + factory + resource
    ├── CctvRequestController (full CRUD)
    ├── FormRequests (Store + Update)
    ├── CctvRequestPolicy
    ├── Pages: Index, Create, Edit, Show
    ├── Approval workflow (status transitions)
    └── This module validates ALL shared components work end-to-end
        │
Phase 4: Remaining Modules (depends on Phase 2, parallelizable)
    ├── Violations (with-OVR + without-OVR) — most complex after Requests
    ├── Accidents
    ├── Apprehensions
    ├── Waste Disposal
    ├── Electrical Incidents
    └── Activity logging (spatie/laravel-activitylog on all models)
        │
Phase 5: Dashboard + Reports (depends on Phase 3+4, needs data)
    ├── DashboardStatsService
    ├── Dashboard page with all chart widgets
    ├── ReportExportService (Excel + Word)
    └── Reports index page
        │
Phase 6: Admin + Hardening (depends on Phase 1, mostly independent)
    ├── User management CRUD
    ├── Operator management CRUD
    ├── Barangay management CRUD
    ├── Audit log viewer
    └── Security review (rate limiting, headers, policy audit)
```

**Key dependency insight:** Phase 3 (first module) is the riskiest phase because it validates every shared component and pattern. If DataTable, FileUpload, or DocumentNumberService has issues, they surface here. All subsequent modules reuse these proven components, making Phase 4 faster per-module. Build the most complex module (CCTV Requests with its approval workflow) first to flush out architectural issues early.

## Sources

- Dev spec: `docs/CCTV_MES_Dev_Spec.md` (authoritative project specification)
- Existing codebase analysis: Laravel 12 Breeze + Fortify + Inertia + Vue 3 scaffold
- HTML prototype: `docs/cctv_prototype_4.html` (UI reference)
- Laravel 12 conventions (Inertia rendering, FormRequests, Policies, Eloquent)
- Spatie packages: laravel-permission v6, laravel-activitylog v4 (standard patterns)
- TanStack Table Vue adapter: server-side pagination pattern
- Chart.js + vue-chartjs: standard chart wrapper pattern

---
*Architecture research for: CCTV Monitoring & Enforcement System (Navotas City)*
*Researched: 2026-03-07*
