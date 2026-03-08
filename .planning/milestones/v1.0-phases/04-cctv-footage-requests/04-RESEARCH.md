# Phase 4: CCTV Footage Requests - Research

**Researched:** 2026-03-07
**Domain:** Laravel 12 Inertia/Vue CRUD module with approval workflow, filtering, and Excel export
**Confidence:** HIGH

## Summary

Phase 4 is the first full CRUD module in the application. It wires together a CctvRequestController (index, store, update, approve, close, export) with an Inertia Vue page that uses all Phase 3 shared components (DataTable, FilterBar, FormField, FormSelect, FormDateInput, FormTextarea, StatusBadge, ConfirmDialog, DataTablePagination). The data model (CctvRequest), enums (CctvRequestStatus, CctvRequestResult), factory, migration, and DocumentNumberService are already built in Phase 1 -- this phase adds the controller, form requests, policy, export class, and the Vue page with modals.

The main technical domains are: (1) Laravel resource controller with Inertia pagination + server-side filtering/sorting, (2) Inertia useForm for modal-based create/edit, (3) approval workflow state machine with role-based action visibility, (4) Maatwebsite/Excel for filtered export. The codebase already has strong conventions from Phases 1-3 that must be followed precisely.

**Primary recommendation:** Build a single CctvRequestController with 6 actions (index, store, update, approve, close, export), two FormRequest classes (StoreCctvRequestRequest, UpdateCctvRequestRequest), one CctvRequestPolicy, one CctvRequestExport class (Maatwebsite/Excel FromQuery+WithHeadings+WithMapping), and one Vue page (modules/cctv-requests/Index.vue) with embedded create/edit/view/approve modals.

<user_constraints>

## User Constraints (from CONTEXT.md)

### Locked Decisions
- Request starts as `open` on creation
- Operator explicitly clicks a "Submit for Approval" button to transition from `open` to `for_approval` -- no auto-transition on result change
- NEGATIVE result does NOT auto-close -- operator must manually close the request (stays open until explicitly closed)
- Admin approves via inline action button on the table row -- a small dialog pops asking for CSP number, then approves (transitions to `approved`)
- Approve button (check icon) appears only for admin on `for_approval` status rows
- Once approved or closed, the request becomes read-only -- only admin can reopen/edit if needed
- Operators can edit requests in `open` or `for_approval` status
- Modal dialog (shadcn Dialog) for both create and edit -- consistent with Phase 3 decision
- Doc number auto-generated server-side on save -- not shown in the create form, user sees it in the table after saving
- Required fields: request_date, case_type, barangay, requesting_party
- Optional fields: location, operator, result, remarks
- Request date defaults to today, operator can change for past requests
- Result (POSITIVE/NEGATIVE/PENDING) settable at creation, defaults to PENDING
- Operator field auto-fills with the logged-in user's linked operator (if they are one), changeable via dropdown to any active operator
- Case type: dropdown with 19 predefined options (18 types + "Other"). When "Other" is selected, a conditional text input appears below for custom case type. Hidden otherwise
- 2-column grid layout on desktop, stacking to 1 column on mobile
- Columns: Doc #, Date, Case Type, Requesting Party, Location, Operator, Result (StatusBadge), Status (StatusBadge), CSP #, Actions
- Actions column: View (eye icon), Edit (pencil icon), Approve (check icon -- admin only, visible only on `for_approval` rows)
- No delete action -- records are never deleted from this module
- Eye icon opens a card-style detail modal with labeled key-value pairs, status badge prominent at top, action buttons at bottom
- Clicking a table row does NOT open the detail -- only the eye icon does
- Edit icon hidden on approved/closed requests (read-only after approval)
- Export button in top bar action slot (next to "+ New Request" button)
- Exports exactly what's on screen -- same columns as the table, filtered by current filter state
- File named `CCTV_Requests_YYYY-MM-DD.xlsx`
- Uses Maatwebsite/Excel (laravel-excel) package for export

### Claude's Discretion
- Form field ordering within the 2-column grid
- Detail modal card layout and styling
- Approve dialog design (CSP number input + confirm)
- "Submit for Approval" button placement (inside edit modal or as table row action)
- Loading/empty states for the table
- Flash message text for create/edit/approve/close actions
- Filter bar configuration (which filters to show, dropdown options populated from DB)
- Pagination default (25 rows)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope

</user_constraints>

<phase_requirements>

## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| RQST-01 | Operator can create new footage request with auto-generated doc_number (MMDDYY-####) | DocumentNumberService already built; controller store action calls `$service->generate('cctv_request', $date)` |
| RQST-02 | Operator can select case type from predefined dropdown (18 types) with free-text fallback | FormSelect component + conditional FormField when "Other" selected; validated server-side |
| RQST-03 | Operator can assign an active operator to the request | Operator model has `is_active` field; populate dropdown from `Operator::where('is_active', true)` |
| RQST-04 | Operator can set result: POSITIVE / NEGATIVE / PENDING with remarks | CctvRequestResult enum already exists; FormSelect + FormTextarea |
| RQST-05 | Request follows approval workflow: open -> for_approval -> approved -> closed | CctvRequestStatus enum; controller actions: `submitForApproval`, `approve`, `close` |
| RQST-06 | NEGATIVE results go directly from open to closed | Per CONTEXT.md: operator must manually close (no auto-close). Controller `close` action validates current status |
| RQST-07 | Admin can approve request and issue CSP number | Approve dialog with CSP input; `role:admin` middleware on approve route; CctvRequestPolicy |
| RQST-08 | User can filter requests by date range, result, case type, barangay, operator | FilterBar + useTableFilters composable; controller index query with conditional where clauses |
| RQST-09 | User can sort requests by any column | DataTable with manual sorting; controller reads `sort`/`direction` query params |
| RQST-10 | Paginated table displays 25 rows by default | DataTablePagination with default per_page=25; controller `->paginate($perPage)` |
| RQST-11 | User can export filtered results to Excel | Maatwebsite/Excel FromQuery export; same filters passed to export query |

</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel Framework | 12 | Backend controller, routing, validation | Project foundation |
| Inertia.js (Laravel + Vue3) | v2 | Server-driven SPA routing, useForm | Established in project |
| Vue 3 | 3.5 | Frontend components | Established in project |
| TanStack Vue Table | 8.21 | DataTable with manual sort/filter/paginate | Already used by DataTable component |
| Maatwebsite/Excel | 3.1 | Excel export (.xlsx) | **NEW** -- must `composer require maatwebsite/excel:^3.1` |
| Tailwind CSS | 4 | Styling | Established in project |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| Spatie Laravel Permission | 7.2 | Role-based access (admin vs operator) | Approve route middleware, policy |
| Spatie Laravel Activitylog | 4.12 | Automatic audit logging | Already on CctvRequest model |
| Laravel Wayfinder | 0.1.9 | TypeScript route functions | Frontend route imports |
| lucide-vue-next | 0.468 | Icons (Eye, Pencil, Check, Plus, Download) | Action buttons |
| class-variance-authority | 0.7.1 | StatusBadge variants | Already used |
| @vueuse/core | 12.8 | useDebounceFn in useTableFilters | Already used |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Maatwebsite/Excel | Raw PhpSpreadsheet | Laravel Excel adds artisan generators, Concerns pattern, auto-chunking -- much less boilerplate |
| CctvRequestPolicy | Inline auth checks | Policy is cleaner, testable, follows Laravel conventions |

**Installation:**
```bash
composer require maatwebsite/excel:^3.1
```

No npm packages needed for this phase.

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/
      CctvRequestController.php          # index, store, update, approve, close, export
    Requests/
      CctvRequest/
        StoreCctvRequestRequest.php       # validation for create
        UpdateCctvRequestRequest.php      # validation for update
  Exports/
    CctvRequestExport.php                 # Maatwebsite FromQuery + WithHeadings + WithMapping
  Policies/
    CctvRequestPolicy.php                 # viewAny, create, update, approve, close

resources/js/
  pages/
    modules/
      cctv-requests/
        Index.vue                         # Main page: table + filter bar + modals
  types/
    cctv-request.ts                       # TypeScript interfaces for CctvRequest data
```

### Pattern 1: Controller with Inertia Pagination
**What:** Single resource controller returning paginated data with filter/sort params
**When to use:** Every module index page in this application
**Example:**
```php
// CctvRequestController::index
public function index(Request $request): Response
{
    $query = CctvRequest::query()
        ->with(['barangay', 'operator'])
        ->when($request->date_from, fn ($q, $v) => $q->whereDate('request_date', '>=', $v))
        ->when($request->date_to, fn ($q, $v) => $q->whereDate('request_date', '<=', $v))
        ->when($request->result, fn ($q, $v) => $q->where('result', $v))
        ->when($request->case_type, fn ($q, $v) => $q->where('case_type', $v))
        ->when($request->barangay_id, fn ($q, $v) => $q->where('barangay_id', $v))
        ->when($request->operator_id, fn ($q, $v) => $q->where('operator_id', $v));

    // Sorting
    $sortField = $request->input('sort', 'request_date');
    $sortDirection = $request->input('direction', 'desc');
    $query->orderBy($sortField, $sortDirection);

    $perPage = $request->input('per_page', 25);

    return Inertia::render('modules/cctv-requests/Index', [
        'requests' => $query->paginate($perPage)->withQueryString(),
        'filters' => $request->only(['date_from', 'date_to', 'result', 'case_type', 'barangay_id', 'operator_id', 'sort', 'direction']),
        'barangays' => Barangay::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        'operators' => Operator::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        'caseTypes' => CctvRequest::CASE_TYPES, // constant array
        'userOperatorId' => $request->user()->operator_id,
    ]);
}
```

### Pattern 2: Inertia useForm with Modal
**What:** Vue modal with useForm for server-side validated create/edit
**When to use:** Create and edit forms in modal dialogs
**Example:**
```typescript
// Inside Index.vue <script setup>
const form = useForm({
    request_date: new Date().toISOString().slice(0, 10),
    case_type: '',
    case_type_other: '',
    requesting_party: '',
    location: '',
    barangay_id: '',
    operator_id: props.userOperatorId ?? '',
    result: 'PENDING',
    remarks: '',
});

function submitCreate() {
    form.post(route('cctv-requests.store'), {
        preserveScroll: true,
        onSuccess: () => { showCreateModal.value = false; form.reset(); },
    });
}

function submitUpdate(id: number) {
    form.put(route('cctv-requests.update', { cctv_request: id }), {
        preserveScroll: true,
        onSuccess: () => { showEditModal.value = false; },
    });
}
```

### Pattern 3: Approval Workflow State Machine
**What:** Explicit status transitions via dedicated controller actions
**When to use:** The CCTV request approval flow
**Example:**
```php
// Controller actions for workflow transitions
public function submitForApproval(CctvRequest $cctvRequest): RedirectResponse
{
    $this->authorize('update', $cctvRequest);
    abort_unless($cctvRequest->status === CctvRequestStatus::Open, 422, 'Only open requests can be submitted.');
    $cctvRequest->update(['status' => CctvRequestStatus::ForApproval]);
    return back()->with('success', 'Request submitted for approval.');
}

public function approve(Request $request, CctvRequest $cctvRequest): RedirectResponse
{
    $this->authorize('approve', $cctvRequest);
    abort_unless($cctvRequest->status === CctvRequestStatus::ForApproval, 422, 'Only requests pending approval can be approved.');
    $request->validate(['csp_number' => ['required', 'string', 'max:50']]);
    $cctvRequest->update([
        'status' => CctvRequestStatus::Approved,
        'csp_number' => $request->csp_number,
        'approved_by' => $request->user()->id,
        'approved_at' => now(),
    ]);
    return back()->with('success', 'Request approved.');
}

public function close(CctvRequest $cctvRequest): RedirectResponse
{
    $this->authorize('close', $cctvRequest);
    abort_unless(
        in_array($cctvRequest->status, [CctvRequestStatus::Open, CctvRequestStatus::ForApproval]),
        422, 'Only open or pending requests can be closed.'
    );
    $cctvRequest->update(['status' => CctvRequestStatus::Closed]);
    return back()->with('success', 'Request closed.');
}
```

### Pattern 4: Filtered Excel Export
**What:** Pass current filter state to export class that builds matching query
**When to use:** Export button that downloads what user sees on screen
**Example:**
```php
public function export(Request $request): BinaryFileResponse
{
    $filters = $request->only(['date_from', 'date_to', 'result', 'case_type', 'barangay_id', 'operator_id']);
    $filename = 'CCTV_Requests_' . now()->format('Y-m-d') . '.xlsx';
    return Excel::download(new CctvRequestExport($filters), $filename);
}
```

### Anti-Patterns to Avoid
- **Inline validation in controller:** Always use FormRequest classes. Existing convention uses array-based rules.
- **N+1 queries:** Always eager-load `barangay` and `operator` relationships in the index query.
- **Hardcoded status strings:** Always use `CctvRequestStatus` and `CctvRequestResult` enums for comparisons and assignments.
- **Raw DB queries for model operations:** Use `CctvRequest::query()` not `DB::table('cctv_requests')`. The DocumentNumberService is the only exception (explicitly decided in Phase 1).
- **Missing `withQueryString()`:** Pagination must call `->withQueryString()` so filter params persist across pages.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Excel generation | Custom CSV writer or PhpSpreadsheet wrapper | Maatwebsite/Excel with FromQuery + WithHeadings + WithMapping | Handles chunking, memory management, column types, auto-sizing |
| Authorization checks | `if ($user->hasRole('admin'))` scattered in controller | CctvRequestPolicy + `$this->authorize()` | Centralized, testable, follows Laravel convention |
| Document number generation | Manual increment logic | DocumentNumberService::generate() | Already built with DB-level locking for atomicity |
| Status badge styling | Custom CSS per status | StatusBadge component with CVA variants | Already built with all required variants |
| Table filtering/sorting | Custom URL param management | useTableFilters composable + FilterBar component | Already built with debounce, URL sync, immediate triggers |
| Pagination | Custom pagination UI | DataTablePagination component | Already built with Inertia-aware navigation |

**Key insight:** Phase 3 built all the shared components specifically for this module. The implementation is primarily wiring -- connecting existing building blocks with the new controller and page.

## Common Pitfalls

### Pitfall 1: Forgetting Eager Loading
**What goes wrong:** N+1 queries when rendering barangay.name and operator.name in the table
**Why it happens:** Forgetting `->with(['barangay', 'operator'])` on the index query
**How to avoid:** Always include `->with(['barangay', 'operator'])` in the index query. The export query also needs this.
**Warning signs:** Slow page loads, Laravel Debugbar showing 25+ queries per page load

### Pitfall 2: Enum Value Mismatches Between Frontend/Backend
**What goes wrong:** Frontend sends `'positive'` but backend enum expects `'POSITIVE'`
**Why it happens:** CctvRequestResult uses uppercase values (`POSITIVE`, `NEGATIVE`, `PENDING`), CctvRequestStatus uses lowercase (`open`, `for_approval`, `approved`, `closed`)
**How to avoid:** Use the enum values exactly. In the Vue form, set option values to match the enum backing values. StatusBadge already normalizes to lowercase for display.
**Warning signs:** Validation errors on result field, status badge showing grey "unknown" fallback

### Pitfall 3: Missing Filter Params on Export
**What goes wrong:** Export downloads all records instead of filtered set
**Why it happens:** Export button doesn't pass current filter state to the export route
**How to avoid:** Build export URL with current filter params. Use `window.location.href` for the download (not Inertia router, since it's a file download).
**Warning signs:** Exported file has more rows than what's displayed in the table

### Pitfall 4: Approve Route Not Protected
**What goes wrong:** Non-admin users can approve requests
**Why it happens:** Missing `role:admin` middleware or policy check on approve route
**How to avoid:** Use both middleware (`role:admin` on the route group) AND policy (`$this->authorize('approve', $cctvRequest)` in controller). Belt and suspenders.
**Warning signs:** Approve button visible to operators, operators getting 403 errors

### Pitfall 5: Case Type "Other" Validation
**What goes wrong:** `case_type_other` is empty when `case_type` is "Other"
**Why it happens:** Missing conditional validation rule
**How to avoid:** In FormRequest: `'case_type_other' => ['required_if:case_type,Other', 'nullable', 'string', 'max:200']`
**Warning signs:** Records saved with case_type "Other" but no description

### Pitfall 6: Sort Field Injection
**What goes wrong:** SQL injection or error via sort param
**Why it happens:** Blindly passing user input to `orderBy()`
**How to avoid:** Validate sort field against an allowlist of valid column names before passing to `orderBy()`
**Warning signs:** SQL errors in logs, unexpected sort behavior

### Pitfall 7: Export as Inertia Visit Instead of File Download
**What goes wrong:** Page reloads or shows JSON instead of downloading file
**Why it happens:** Using Inertia router.get() for the export URL
**How to avoid:** Use `window.location.href = exportUrl` or an `<a>` tag for the export route. Maatwebsite/Excel returns a BinaryFileResponse which is not an Inertia response.
**Warning signs:** No file download, page navigation instead

## Code Examples

### CctvRequestPolicy
```php
// Source: Laravel authorization conventions
class CctvRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users
    }

    public function create(User $user): bool
    {
        return true; // All authenticated users (operators and admins)
    }

    public function update(User $user, CctvRequest $cctvRequest): bool
    {
        // Admin can edit anything; operators can edit open/for_approval
        if ($user->hasRole('admin')) {
            return true;
        }
        return in_array($cctvRequest->status, [CctvRequestStatus::Open, CctvRequestStatus::ForApproval]);
    }

    public function approve(User $user, CctvRequest $cctvRequest): bool
    {
        return $user->hasRole('admin') && $cctvRequest->status === CctvRequestStatus::ForApproval;
    }

    public function close(User $user, CctvRequest $cctvRequest): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        return in_array($cctvRequest->status, [CctvRequestStatus::Open, CctvRequestStatus::ForApproval]);
    }
}
```

### CctvRequestExport (Maatwebsite/Excel)
```php
// Source: https://docs.laravel-excel.com/3.1/exports/
class CctvRequestExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private array $filters) {}

    public function query(): Builder
    {
        return CctvRequest::query()
            ->with(['barangay', 'operator'])
            ->when($this->filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('request_date', '>=', $v))
            ->when($this->filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('request_date', '<=', $v))
            ->when($this->filters['result'] ?? null, fn ($q, $v) => $q->where('result', $v))
            ->when($this->filters['case_type'] ?? null, fn ($q, $v) => $q->where('case_type', $v))
            ->when($this->filters['barangay_id'] ?? null, fn ($q, $v) => $q->where('barangay_id', $v))
            ->when($this->filters['operator_id'] ?? null, fn ($q, $v) => $q->where('operator_id', $v))
            ->orderBy('request_date', 'desc');
    }

    public function headings(): array
    {
        return ['Doc #', 'Date', 'Case Type', 'Requesting Party', 'Location', 'Operator', 'Result', 'Status', 'CSP #'];
    }

    public function map($row): array
    {
        return [
            $row->doc_number,
            $row->request_date->format('m/d/Y'),
            $row->case_type === 'Other' ? $row->case_type_other : $row->case_type,
            $row->requesting_party,
            $row->location,
            $row->operator?->name,
            $row->result->value,
            $row->status->value,
            $row->csp_number,
        ];
    }
}
```

### Route Registration
```php
// In routes/web.php, replace the placeholder
Route::middleware(['auth', 'verified'])->group(function () {
    // CCTV Requests (non-resourceful for fine-grained control)
    Route::get('cctv-requests', [CctvRequestController::class, 'index'])->name('cctv-requests.index');
    Route::post('cctv-requests', [CctvRequestController::class, 'store'])->name('cctv-requests.store');
    Route::put('cctv-requests/{cctvRequest}', [CctvRequestController::class, 'update'])->name('cctv-requests.update');
    Route::patch('cctv-requests/{cctvRequest}/submit', [CctvRequestController::class, 'submitForApproval'])->name('cctv-requests.submit');
    Route::patch('cctv-requests/{cctvRequest}/close', [CctvRequestController::class, 'close'])->name('cctv-requests.close');
    Route::get('cctv-requests/export', [CctvRequestController::class, 'export'])->name('cctv-requests.export');

    Route::middleware(['role:admin'])->group(function () {
        Route::patch('cctv-requests/{cctvRequest}/approve', [CctvRequestController::class, 'approve'])->name('cctv-requests.approve');
    });
});
```

### Case Types Constant
```php
// On CctvRequest model
public const CASE_TYPES = [
    'Theft',
    'Robbery / Hold-up',
    'Physical Injury',
    'Vehicular Accident',
    'Hit and Run',
    'Missing / Lost Item',
    'Missing Person',
    'Missing Animal',
    'Damage to Property',
    'Malicious Mischief',
    'Estafa',
    'Carnapping',
    'Scandal',
    'Stabbing Incident',
    'Road Rage',
    'Criminal Case',
    'Illegal Parking / Obstruction',
    'Traffic Violation',
    'Other',
];
```

### TypeScript Interface
```typescript
// resources/js/types/cctv-request.ts
export type CctvRequestData = {
    id: number;
    doc_number: string;
    request_date: string;
    case_type: string;
    case_type_other: string | null;
    requesting_party: string;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    result: 'POSITIVE' | 'NEGATIVE' | 'PENDING';
    remarks: string | null;
    status: 'open' | 'for_approval' | 'approved' | 'closed';
    csp_number: string | null;
    approved_by: number | null;
    approved_at: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
};
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Laravel resource controllers | Individual route definitions | N/A | Fine-grained control over workflow actions (submit, approve, close) |
| Blade views with jQuery tables | Inertia + Vue + TanStack Table | Project foundation | Server-side filtering with SPA feel |
| CSV export via fputcsv | Maatwebsite/Excel FromQuery | Established library | Proper .xlsx with chunking, headers, formatting |

**Deprecated/outdated:**
- Do NOT use `$casts` property on models -- use `casts()` method (Laravel 12 convention, already followed)
- Do NOT register middleware in Kernel.php -- use `bootstrap/app.php` (already configured)

## Open Questions

1. **"Submit for Approval" button placement**
   - What we know: User wants explicit button click (not auto-transition). Could be in edit modal footer or as a table row action icon.
   - Recommendation: Place it as a table row action button (arrow-right-circle icon) visible on `open` status rows. This keeps the edit modal focused on data entry and makes the workflow action visible in the table. Alternatively, it could be a button in the detail (view) modal footer alongside a "Close" button.

2. **Export route ordering**
   - What we know: Route `cctv-requests/export` must be registered BEFORE `cctv-requests/{cctvRequest}` to avoid the `{cctvRequest}` wildcard catching "export" as a model ID.
   - Recommendation: Define the export GET route before any routes with `{cctvRequest}` parameter.

3. **Filter query extraction into reusable scope**
   - What we know: The same filter query logic is used in both the controller index and the export class.
   - Recommendation: Extract a `scopeFiltered` method on the CctvRequest model to DRY the filtering logic. Both index and export can call `CctvRequest::filtered($filters)->with(...)`.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 with pest-plugin-laravel v4.1 |
| Config file | `tests/Pest.php` (Feature tests auto-extend TestCase + RefreshDatabase) |
| Quick run command | `php artisan test --compact --filter=CctvRequest` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| RQST-01 | Create request with auto-generated doc number | feature | `php artisan test --compact --filter=CctvRequestTest::test_operator_can_create` | -- Wave 0 |
| RQST-02 | Select case type from dropdown, "Other" with free text | feature | `php artisan test --compact --filter=CctvRequestTest::test_other_case_type` | -- Wave 0 |
| RQST-03 | Assign active operator | feature | `php artisan test --compact --filter=CctvRequestTest::test_assign_operator` | -- Wave 0 |
| RQST-04 | Set result with remarks | feature | `php artisan test --compact --filter=CctvRequestTest::test_set_result` | -- Wave 0 |
| RQST-05 | Approval workflow transitions | feature | `php artisan test --compact --filter=CctvRequestTest::test_workflow` | -- Wave 0 |
| RQST-06 | NEGATIVE result manual close | feature | `php artisan test --compact --filter=CctvRequestTest::test_close_negative` | -- Wave 0 |
| RQST-07 | Admin approve with CSP number | feature | `php artisan test --compact --filter=CctvRequestTest::test_admin_approve` | -- Wave 0 |
| RQST-08 | Filter by date range, result, case type, barangay, operator | feature | `php artisan test --compact --filter=CctvRequestTest::test_filter` | -- Wave 0 |
| RQST-09 | Sort by any column | feature | `php artisan test --compact --filter=CctvRequestTest::test_sort` | -- Wave 0 |
| RQST-10 | Paginated table default 25 | feature | `php artisan test --compact --filter=CctvRequestTest::test_pagination` | -- Wave 0 |
| RQST-11 | Export filtered results to Excel | feature | `php artisan test --compact --filter=CctvRequestExportTest` | -- Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=CctvRequest`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/CctvRequestTest.php` -- covers RQST-01 through RQST-10
- [ ] `tests/Feature/CctvRequestExportTest.php` -- covers RQST-11
- [ ] Maatwebsite/Excel package: `composer require maatwebsite/excel:^3.1`

## Sources

### Primary (HIGH confidence)
- Codebase inspection: `app/Models/CctvRequest.php`, `app/Services/DocumentNumberService.php`, `app/Enums/CctvRequestStatus.php`, `app/Enums/CctvRequestResult.php` -- verified model, service, enums are ready
- Codebase inspection: `resources/js/components/DataTable.vue`, `FilterBar.vue`, `FormField.vue`, `FormSelect.vue`, `StatusBadge.vue`, `ConfirmDialog.vue`, `DataTablePagination.vue` -- verified shared components are ready
- Codebase inspection: `routes/web.php` line 14 -- placeholder route exists, needs replacement
- Codebase inspection: `app/Http/Middleware/HandleInertiaRequests.php` -- confirmed moduleCounts sharing pattern
- Codebase inspection: `bootstrap/app.php` -- confirmed middleware alias setup for `role`, `permission`
- Codebase inspection: `app/Http/Requests/Settings/ProfileUpdateRequest.php`, `app/Concerns/ProfileValidationRules.php` -- confirmed array-based validation rules convention
- Codebase inspection: `tests/Pest.php` -- confirmed Feature tests use TestCase + RefreshDatabase

### Secondary (MEDIUM confidence)
- [Laravel Excel Official Docs](https://docs.laravel-excel.com/3.1/getting-started/installation.html) -- installation, version 3.1
- [Laravel Excel Exports - FromQuery](https://docs.laravel-excel.com/3.1/exports/from-query.html) -- FromQuery interface pattern
- [Laravel Excel Exports - Mapping](https://docs.laravel-excel.com/3.1/exports/mapping.html) -- WithHeadings + WithMapping pattern
- [Packagist maatwebsite/excel](https://packagist.org/packages/maatwebsite/excel) -- version 3.1.67, Laravel 12 compatible

### Tertiary (LOW confidence)
None -- all findings verified against codebase or official documentation.

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- all libraries verified in composer.json/package.json except Maatwebsite/Excel which was verified via Packagist and official docs
- Architecture: HIGH -- patterns derived directly from existing codebase conventions (controller structure, Inertia render, useForm, FormRequest, Pest tests)
- Pitfalls: HIGH -- identified from codebase analysis (enum value formats, eager loading needs, route ordering) and standard Laravel/Inertia concerns

**Research date:** 2026-03-07
**Valid until:** 2026-04-07 (stable stack, no fast-moving dependencies)
