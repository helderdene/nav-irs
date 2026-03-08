# Phase 11: Admin & Management - Research

**Researched:** 2026-03-08
**Domain:** Admin CRUD pages, audit log viewer, record ownership enforcement, soft delete
**Confidence:** HIGH

## Summary

Phase 11 implements four admin-only pages (Users, Operators, Barangays, Audit Log) with CRUD operations via modal forms, plus cross-cutting concerns: deactivated-user blocking middleware, record ownership enforcement in all existing module policies, and soft delete on all module models. The codebase already has all the foundation: placeholder routes at `/admin/*` behind `role:admin` middleware, sidebar navigation with Admin section, existing factories for User/Operator/Barangay, `is_active` booleans on all three models, Spatie Activitylog with `log_name` per model, and ConfirmDialog/Dialog components ready for modal forms.

The three admin management pages (Users, Operators, Barangays) follow the exact same pattern as the existing CCTV Requests Index page: DataTable + FilterBar + modal Dialog for create/edit, using `useForm` from Inertia for form submission. The audit log page queries `Spatie\Activitylog\Models\Activity` with expandable rows showing `properties.old` and `properties.attributes` diffs. Ownership enforcement updates all 6 existing module policies to check `operator_id` FK against `$user->operator_id`, and enforcer role gets view-only (deny update/delete). Soft delete adds the `SoftDeletes` trait to all module models plus a migration for `deleted_at` columns.

**Primary recommendation:** Build backend first (controllers, policies, middleware, soft delete migration), then frontend pages, since ownership enforcement and middleware touch existing code and need test coverage before UI work.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Block deactivated users on next request via middleware check on `is_active` (redirect to login with "Account deactivated" message)
- Deactivated users appear in admin management table but are hidden from operator/user dropdowns throughout the app
- Simple toggle to reactivate -- admin clicks "Activate" and user can log in again immediately
- Admin cannot deactivate themselves (prevent self-lockout)
- Expandable rows: table shows user, action, model type, timestamp; click to expand and see before/after field changes from activitylog properties
- Filters: user, action type (created/updated/deleted), and date range -- matches ADMN-05 requirements
- Shows entries from all models (CCTV requests, violations, waste disposals, etc.) -- full system audit trail
- Each log entry links to the affected record's module page (e.g., CctvRequest entry links to CCTV Requests index)
- "Own records" defined by `operator_id` FK -- the assigned operator owns the record
- Operators see all records in index tables (situational awareness for control center) but can only edit records assigned to their operator_id
- Admin can edit any record regardless of ownership
- Enforcers are view-only -- can create incidents via unified form and view index pages, no edit/delete
- Only admin can delete records; deletion requires confirmation dialog
- Soft delete on all models -- records marked deleted but retained in DB (government data retention)
- 4 separate full pages: /admin/users, /admin/operators, /admin/barangays, /admin/audit-log (matches existing sidebar navigation pattern)
- Modal forms for create and edit (reuses existing ConfirmDialog/modal patterns)
- Admin sets password on user creation (types password, hands credentials to user in office)
- Edit user modal includes optional "New Password" field (leave blank to keep current) for admin password resets

### Claude's Discretion
- Modal form field layout and validation UX
- Soft delete implementation approach (SoftDeletes trait vs custom)
- Audit log pagination size and expandable row animation
- How to map activity log_name to module routes for clickable links

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope.
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| ADMN-01 | Admin can create, edit, deactivate user accounts | UserController with store/update actions, StoreUserRequest/UpdateUserRequest, modal forms on Users page, `is_active` toggle |
| ADMN-02 | Admin can assign roles (admin, operator, enforcer) to users | FormSelect for role in user create/edit modal, `$user->syncRoles()` in controller |
| ADMN-03 | Admin can create, edit, deactivate operators (name, badge number, team, shift) | OperatorController with CRUD, existing Operator model + factory, modal forms |
| ADMN-04 | Admin can manage barangay records (name, captain, zone) | BarangayController with CRUD, existing Barangay model + factory, modal forms |
| ADMN-05 | Admin can view audit log (read-only, filterable by user, action, date) | AuditLogController querying Activity model, FilterBar with user/action/date filters, expandable rows |
| ADMN-06 | Operator can edit only their own records; admin can edit any record | Update all 6 module policies: check `$user->operator_id === $model->operator_id`, admin bypass |
| ADMN-07 | Only admin can delete records; delete requires confirmation dialog | Add `delete` method to policies, add DELETE routes, ConfirmDialog on frontend, SoftDeletes trait |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel SoftDeletes | Built-in (v12) | Soft delete with `deleted_at` column | Laravel's built-in `Illuminate\Database\Eloquent\SoftDeletes` trait; no external dependency |
| Spatie Activitylog | Already installed | Audit log data source | Already logs all CRUD with old/new values, log_name, causer, IP |
| Spatie Permission | Already installed | Role checks in policies | Already used for `$user->hasRole()` and `role:admin` middleware |
| Inertia useForm | @inertiajs/vue3 v2 | Modal form submission | Already used in all module edit modals |
| shadcn-vue Dialog | Already installed | Modal create/edit forms | Already used for edit modals in CCTV Requests, etc. |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| DataTable.vue | Existing component | Admin table displays | All 4 admin pages |
| FilterBar.vue | Existing component | Audit log + management table filters | Audit log page, optionally users/operators/barangays |
| ConfirmDialog.vue | Existing component | Delete confirmation | ADMN-07 delete confirmation |
| StatusBadge.vue | Existing component | Active/inactive status pills | User/operator/barangay active status |
| useTableFilters.ts | Existing composable | Filter state with Inertia router | Audit log filters |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| SoftDeletes trait | Custom `is_deleted` boolean | SoftDeletes is the Laravel standard; handles query scoping, restoring, force deleting automatically |
| Middleware for deactivated users | Policy checks | Middleware catches ALL requests early; policy would need to be added everywhere |

## Architecture Patterns

### Recommended Project Structure
```
app/
  Http/
    Controllers/
      Admin/
        UserController.php          # CRUD for users
        OperatorController.php      # CRUD for operators
        BarangayController.php      # CRUD for barangays
        AuditLogController.php      # Read-only index with filters
    Middleware/
      EnsureUserIsActive.php        # Block deactivated users
    Requests/
      Admin/
        StoreUserRequest.php
        UpdateUserRequest.php
        StoreOperatorRequest.php
        UpdateOperatorRequest.php
        StoreBarangayRequest.php
        UpdateBarangayRequest.php

resources/js/
  pages/
    admin/
      users/
        Index.vue                   # DataTable + create/edit modals
      operators/
        Index.vue
      barangays/
        Index.vue
      audit-log/
        Index.vue                   # DataTable with expandable rows
  types/
    admin.ts                        # TypeScript interfaces for admin pages
```

### Pattern 1: Admin Controller (CRUD with Modal Forms)
**What:** Standard resource controller returning paginated data with Inertia, handling store/update/destroy via form requests
**When to use:** All 3 management pages (users, operators, barangays)
**Example:**
```php
// Follows existing ViolationController pattern
class UserController extends Controller
{
    private const SORTABLE_COLUMNS = ['name', 'username', 'email', 'is_active', 'created_at'];

    public function index(Request $request): Response
    {
        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'name';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $users = User::query()
            ->with(['roles', 'operator'])
            ->when($request->input('search'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%")
                ->orWhere('username', 'like', "%{$s}%"))
            ->when($request->input('role'), fn ($q, $r) => $q->role($r))
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'filters' => $request->only(['search', 'role']),
            'operators' => Operator::query()->where('is_active', true)
                ->select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->except('role'));
        $user->syncRoles([$request->validated('role')]);
        return back()->with('success', 'User created successfully.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->except(['role', 'password']);
        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }
        $user->update($data);
        $user->syncRoles([$request->validated('role')]);
        return back()->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Cannot delete your own account.');
        }
        $user->delete(); // SoftDeletes
        return back()->with('success', 'User deleted successfully.');
    }
}
```

### Pattern 2: Deactivated User Middleware
**What:** Middleware that checks `is_active` on authenticated user and redirects to login if false
**When to use:** Register globally on web middleware stack after auth
**Example:**
```php
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($request->user() && !$request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->with('error', 'Your account has been deactivated.');
        }
        return $next($request);
    }
}
```

### Pattern 3: Ownership Enforcement in Policies
**What:** Update all 6 existing module policies to check operator_id ownership
**When to use:** Every policy update() and new delete() method
**Example:**
```php
// Update pattern for ALL 6 module policies
public function update(User $user, Violation $violation): bool
{
    if ($user->hasRole('admin')) {
        return true;
    }

    if ($user->hasRole('enforcer')) {
        return false; // View-only
    }

    // Operator can only edit their own records
    return $user->operator_id !== null
        && $user->operator_id === $violation->operator_id;
}

public function delete(User $user, Violation $violation): bool
{
    return $user->hasRole('admin');
}
```

### Pattern 4: Audit Log with Expandable Rows
**What:** Query Activity model with filters, return paginated data including properties for before/after display
**When to use:** Audit log page
**Example:**
```php
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = min((int) $request->input('per_page', 25), 100);

        $activities = Activity::query()
            ->with('causer')
            ->when($request->input('causer_id'), fn ($q, $id) => $q->where('causer_id', $id))
            ->when($request->input('event'), fn ($q, $e) => $q->where('event', $e))
            ->when($request->input('date_from'), fn ($q, $d) => $q->where('created_at', '>=', $d))
            ->when($request->input('date_to'), fn ($q, $d) => $q->where('created_at', '<=', $d . ' 23:59:59'))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $activities->through(fn (Activity $a) => [
            'id' => $a->id,
            'log_name' => $a->log_name,
            'event' => $a->event,
            'description' => $a->description,
            'causer_name' => $a->causer?->name ?? 'System',
            'subject_type' => class_basename($a->subject_type ?? ''),
            'subject_id' => $a->subject_id,
            'properties' => $a->properties,
            'created_at' => $a->created_at->toISOString(),
        ]);

        return Inertia::render('admin/audit-log/Index', [
            'activities' => $activities,
            'filters' => $request->only(['causer_id', 'event', 'date_from', 'date_to']),
            'users' => User::query()->select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }
}
```

### Pattern 5: log_name to Module Route Mapping (Frontend)
**What:** Map activity log_name values to frontend route URLs for clickable links
**When to use:** Audit log expandable row "View Record" link
**Example:**
```typescript
const moduleRouteMap: Record<string, string> = {
    cctv_request: '/cctv-requests',
    violation: '/violations',
    apprehension: '/apprehensions',
    accident: '/accidents',
    waste_disposal: '/waste-disposals',
    electrical_incident: '/electrical-incidents',
    user: '/admin/users',
    operator: '/admin/operators',
    barangay: '/admin/barangays',
};

function getModuleLink(logName: string): string | null {
    return moduleRouteMap[logName] ?? null;
}
```

### Anti-Patterns to Avoid
- **Separate create/edit pages instead of modals:** Context decision specifies modals. Do NOT create separate create.vue or edit.vue pages -- use Dialog components inline on the Index page, exactly like the CCTV Requests edit modal.
- **Custom is_deleted boolean instead of SoftDeletes:** Use Laravel's built-in SoftDeletes trait which auto-scopes queries and provides `withTrashed()`, `trashed()`, `forceDelete()`, `restore()`.
- **Checking ownership in controllers instead of policies:** All authorization must go through policies via `Gate::authorize()` to match existing patterns.
- **Adding delete buttons for non-admin users:** Frontend must check `isAdmin` computed and only render delete buttons for admin role.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Soft delete | Custom `is_deleted` column + manual query scoping | Laravel `SoftDeletes` trait | Auto-scopes all queries, provides `withTrashed()`, `restore()`, `forceDelete()` |
| Deactivated user filter on dropdowns | Custom query in every controller | Add `->where('is_active', true)` scope to models or filter at query level | Already used in existing controllers (e.g., `Operator::query()->where('is_active', true)`) |
| Role-based authorization | Custom `if/else` in controllers | Spatie Permission `$user->hasRole()` in policies + `Gate::authorize()` | Already established pattern across all module controllers |
| Audit log data | Custom logging table | Spatie Activitylog `Activity` model | Already logging all changes with old/new values, causer, IP |
| Expandable table rows | Custom accordion | shadcn-vue Collapsible or simple Vue `v-show` toggle | Lightweight, no extra dependency |
| Password hashing | Manual `Hash::make()` | Model `password` cast to `'hashed'` | Already set in User model casts -- auto-hashes on assignment |

## Common Pitfalls

### Pitfall 1: Self-Deactivation / Self-Deletion
**What goes wrong:** Admin deactivates or deletes their own account, locking themselves out
**Why it happens:** No guard rail in controller
**How to avoid:** Add `$user->id === auth()->id()` check in both deactivate and delete actions; return error flash message
**Warning signs:** Test for self-deactivation fails or is missing

### Pitfall 2: SoftDeletes Breaking Existing Queries
**What goes wrong:** After adding SoftDeletes, all existing queries automatically exclude soft-deleted records, potentially changing module counts and dashboard stats
**Why it happens:** SoftDeletes adds a global scope that filters `deleted_at IS NULL` on all queries
**How to avoid:** This is actually desired behavior (deleted records should not appear in active lists). Verify that sidebar module counts and dashboard stats correctly exclude deleted records after trait addition. The audit log should use `Activity` model (not affected by SoftDeletes on subject models).
**Warning signs:** Module counts change unexpectedly after migration

### Pitfall 3: Ownership Check When operator_id is NULL
**What goes wrong:** Records created without an operator_id (e.g., CCTV requests with no assigned operator) become uneditable by any operator
**Why it happens:** `$user->operator_id === $model->operator_id` both being null evaluates to true, or the comparison breaks on null
**How to avoid:** Policy must handle null case: if model's operator_id is null, only admin can edit (or define fallback behavior). Recommended: if `$model->operator_id` is null, allow the record creator to edit (check `created_by`), or restrict to admin only.
**Warning signs:** Operators unable to edit records they created when operator wasn't assigned

### Pitfall 4: Password Visibility in Activity Log
**What goes wrong:** Changing a user's password gets logged in the activity log with the hashed password value
**Why it happens:** LogsActivity logs all fillable attributes including `password`
**How to avoid:** The User model's `getActivitylogOptions()` uses `logFillable()`. Since password is in `$fillable` and in `$hidden`, the `LogOptions` should use `->logExcept(['password'])` or ensure the hidden attributes are excluded. Verify that password changes don't appear in activity log properties.
**Warning signs:** Activity log shows hashed password strings in old/new values

### Pitfall 5: Middleware Ordering for Deactivated Users
**What goes wrong:** EnsureUserIsActive middleware runs before auth middleware, `$request->user()` is null
**Why it happens:** Middleware ordering in bootstrap/app.php
**How to avoid:** Append EnsureUserIsActive AFTER the default auth middleware in the web stack, or apply it only to authenticated route groups
**Warning signs:** Null pointer errors on unauthenticated routes

### Pitfall 6: Deactivated Users Still in Dropdowns
**What goes wrong:** After deactivating a user, their associated operator still appears in operator dropdowns across all modules
**Why it happens:** Operator `is_active` is separate from User `is_active`; deactivating a user doesn't automatically deactivate their operator
**How to avoid:** Deactivating a user should be independent of operator status. Operator dropdowns already filter by `Operator::query()->where('is_active', true)`. Admin should deactivate the operator separately if needed. Document this in the admin UI (e.g., show linked operator status in user management).

## Code Examples

### Existing Pattern: Controller with Gate::authorize
```php
// Source: app/Http/Controllers/ViolationController.php
public function update(UpdateViolationRequest $request, Violation $violation): RedirectResponse
{
    Gate::authorize('update', $violation);
    $validated = $request->validated();
    // ... photo handling ...
    $violation->update($data);
    return back()->with('success', 'Violation updated successfully.');
}
```

### Existing Pattern: Modal Form with useForm (Vue)
```typescript
// Source: resources/js/pages/modules/cctv-requests/Index.vue
const editForm = useForm({
    request_date: '',
    case_type: '',
    // ...
});

function openEditModal(request: CctvRequestData): void {
    selectedRequest.value = request;
    editForm.request_date = request.request_date;
    // ... populate fields ...
    showEditModal.value = true;
}

function submitEdit(): void {
    if (!selectedRequest.value) return;
    editForm.put(update(selectedRequest.value.id).url, {
        preserveScroll: true,
        onSuccess: () => { showEditModal.value = false; },
    });
}
```

### Existing Pattern: FilterBar Configuration
```typescript
// Source: resources/js/pages/modules/cctv-requests/Index.vue
const filterConfigs: FilterConfig[] = [
    { key: 'date_from', type: 'date', label: 'From' },
    { key: 'date_to', type: 'date', label: 'To' },
    { key: 'result', type: 'select', label: 'Result', placeholder: 'All Results',
      options: [
          { value: 'POSITIVE', label: 'Positive' },
          // ...
      ],
    },
];
```

### Existing Pattern: Policy with Role Check
```php
// Source: app/Policies/ViolationPolicy.php (CURRENT - to be updated)
public function update(User $user, Violation $violation): bool
{
    if ($user->hasRole('admin')) {
        return true;
    }
    return true; // Phase 11 will replace this with ownership check
}
```

### Existing Pattern: Activity Log Structure
```php
// Source: app/Models/Barangay.php
public function getActivitylogOptions(): LogOptions
{
    return LogOptions::defaults()
        ->logFillable()
        ->logOnlyDirty()
        ->dontSubmitEmptyLogs()
        ->useLogName('barangay');
}
```

### Activity Log Data Structure (from existing AuditLogTest)
```php
// Activity record properties:
// $activity->event = 'created' | 'updated' | 'deleted'
// $activity->causer_type = 'App\Models\User'
// $activity->causer_id = user who made the change
// $activity->subject_type = 'App\Models\Barangay' (model class)
// $activity->subject_id = id of affected record
// $activity->log_name = 'barangay' | 'violation' | 'cctv_request' etc.
// $activity->properties = {
//     'old': { 'name': 'Tanza 1' },        // for updates
//     'attributes': { 'name': 'Tanza 2' },  // for creates/updates
//     'ip': '192.168.1.100'
// }
```

### Soft Delete Migration Pattern
```php
// Add deleted_at to all module models
Schema::table('users', function (Blueprint $table) {
    $table->softDeletes();
});
// Repeat for: operators, barangays, cctv_requests, violations,
// apprehensions, accidents, waste_disposals, electrical_incidents
```

### Middleware Registration Pattern
```php
// Source: bootstrap/app.php -- where to add EnsureUserIsActive
->withMiddleware(function (Middleware $middleware): void {
    $middleware->web(append: [
        HandleInertiaRequests::class,
        AddLinkHeadersForPreloadedAssets::class,
        EnsureUserIsActive::class, // After auth, before page rendering
    ]);
})
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| Returning `true` in all policy update methods | Ownership-based authorization with operator_id check | Phase 11 | 6 policies updated, operators restricted to own records |
| No soft delete on models | SoftDeletes trait on all 8+ models | Phase 11 | deleted records retained in DB, `deleted_at` column added |
| No deactivated user blocking | Middleware blocks on every request | Phase 11 | Deactivated users immediately logged out |
| Placeholder "Coming Soon" pages | Full CRUD admin pages with modals | Phase 11 | 4 new functional pages replace placeholders |

**Deprecated/outdated:**
- Placeholder `ComingSoon.vue` routes in web.php: Will be replaced with real controller routes
- `return true` in all module policy update methods: Will be replaced with ownership checks

## Open Questions

1. **Operator_id NULL ownership fallback**
   - What we know: Records can have `operator_id = null` (e.g., CCTV requests with no assigned operator)
   - What's unclear: Should operator with null operator_id be able to edit a record with null operator_id? Or should only the `created_by` user or admin be allowed?
   - Recommendation: For records with null `operator_id`, allow edit only for admin or the creator (`created_by === auth()->id()`). This is safe and prevents accidental access.

2. **Soft-deleted records in audit log**
   - What we know: Activity log entries reference `subject_id` which points to soft-deleted records
   - What's unclear: Should "View Record" link work for deleted records?
   - Recommendation: Link should navigate to the module index page (not a specific record detail), matching the existing DashboardService activity feed pattern. No need to handle individual soft-deleted record viewing.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=TestName` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| ADMN-01 | Admin CRUD user accounts | feature | `php artisan test --compact --filter=AdminUserTest` | No - Wave 0 |
| ADMN-02 | Admin assigns roles to users | feature | `php artisan test --compact --filter=AdminUserTest` | No - Wave 0 |
| ADMN-03 | Admin CRUD operators | feature | `php artisan test --compact --filter=AdminOperatorTest` | No - Wave 0 |
| ADMN-04 | Admin manages barangays | feature | `php artisan test --compact --filter=AdminBarangayTest` | No - Wave 0 |
| ADMN-05 | Admin views filterable audit log | feature | `php artisan test --compact --filter=AdminAuditLogTest` | No - Wave 0 |
| ADMN-06 | Operator edits own records only | feature | `php artisan test --compact --filter=OwnershipEnforcementTest` | No - Wave 0 |
| ADMN-07 | Only admin deletes with confirmation | feature | `php artisan test --compact --filter=RecordDeletionTest` | No - Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=Admin` or specific test file
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/Admin/UserManagementTest.php` -- covers ADMN-01, ADMN-02
- [ ] `tests/Feature/Admin/OperatorManagementTest.php` -- covers ADMN-03
- [ ] `tests/Feature/Admin/BarangayManagementTest.php` -- covers ADMN-04
- [ ] `tests/Feature/Admin/AuditLogTest.php` -- covers ADMN-05
- [ ] `tests/Feature/OwnershipEnforcementTest.php` -- covers ADMN-06
- [ ] `tests/Feature/RecordDeletionTest.php` -- covers ADMN-07
- [ ] `tests/Feature/DeactivatedUserMiddlewareTest.php` -- covers deactivation blocking

## Sources

### Primary (HIGH confidence)
- Codebase inspection: All existing controllers, models, policies, migrations, Vue pages, and tests
- `app/Models/User.php` -- User model with is_active, operator_id, HasRoles, LogsActivity
- `app/Models/Operator.php` -- Operator model with is_active, badge_number, team, shift
- `app/Models/Barangay.php` -- Barangay model with is_active, captain_name, zone
- `app/Policies/ViolationPolicy.php` -- Existing policy with "Phase 11" TODO comment
- `app/Policies/WasteDisposalPolicy.php` -- Same pattern with Phase 11 TODO
- `routes/web.php` -- Placeholder admin routes at lines 63-66
- `bootstrap/app.php` -- Middleware registration pattern
- `database/migrations/0001_01_01_000004_create_activity_log_table.php` -- Activity log schema
- `tests/Feature/AuditLogTest.php` -- Existing activity log test patterns
- `resources/js/pages/modules/cctv-requests/Index.vue` -- Modal form pattern to follow

### Secondary (MEDIUM confidence)
- Laravel SoftDeletes documentation (training data, stable feature)
- Spatie Activitylog `LogOptions::logExcept()` for password exclusion

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - All libraries already installed and in use
- Architecture: HIGH - Follows existing patterns exactly (controllers, policies, Vue pages, tests)
- Pitfalls: HIGH - Identified from codebase inspection (existing TODOs, null operator_id, middleware ordering)

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (stable -- no external dependencies changing)
