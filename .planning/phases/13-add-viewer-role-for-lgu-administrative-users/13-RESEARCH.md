# Phase 13: Add viewer role for LGU administrative users - Research

**Researched:** 2026-03-08
**Domain:** Role-based access control (RBAC) with Spatie laravel-permission, Laravel policies, Inertia/Vue sidebar & UI gating
**Confidence:** HIGH

## Summary

This phase adds a fourth role ("viewer") to the existing three-role system (admin, operator, enforcer). The viewer role grants read-only access to all module index pages, dashboard, reports, and export functionality while denying all create/update/delete operations. The implementation is well-scoped because the codebase already has clean role-based patterns throughout: Spatie middleware on routes, policy classes per model, `permissions` arrays on sidebar nav items, and `authRoles.includes()` checks in Vue page components.

The primary work is additive: seed the new role, extend existing middleware strings to include `viewer`, add viewer to sidebar permission arrays, deny write operations in policies and the `create-incident` gate, hide the FAB and Ctrl+N shortcut for viewers, and update the role validation in admin user form requests. No new models, migrations, or controllers are needed.

**Primary recommendation:** Extend existing patterns (middleware pipe syntax `role:admin|operator|viewer`, policy `hasRole('viewer')` checks, sidebar `permissions` arrays) rather than introducing new abstractions. The codebase patterns are clean and consistent -- follow them.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Viewers have full read-only access to all 7 module index pages, dashboard, and reports
- Viewers can export data (Excel/PDF) from both module pages and the reports page
- Viewers can open detail/view modals to see full record info and photos -- just no edit/delete actions
- Viewers cannot access the audit log page (admin-only)
- Viewers cannot access admin management pages (users, operators, barangays)
- Viewers see the same sidebar as operators -- all module links, dashboard, reports
- No Admin section visible to viewers
- Floating action button (FAB) and Ctrl+N shortcut hidden for viewers -- they can't create incidents
- Role displayed as "LGU Viewer" in the NavUser component (not just "Viewer")
- Admin creates viewer accounts through existing Users admin page -- just select "viewer" role
- No self-registration or approval flow -- admin handles all account provisioning
- Viewers are NOT linked to an operator record (operator_id stays null) -- they're LGU officials, not CCTV operators
- No limit on number of viewer accounts
- Viewers see all data across all 18 barangays -- no scoping restrictions
- Full field visibility including enforcer names, operator assignments, and internal notes
- Viewer logins are logged in audit trail, but page views are not tracked (too noisy for read-only)

### Claude's Discretion
- Route middleware grouping strategy (new group or extend existing)
- Policy method implementation for viewer authorization
- How to handle the role name internally ("viewer") vs display label ("LGU Viewer")
- Test structure and coverage approach

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| spatie/laravel-permission | Already installed | Role & permission management | Already in use; `Role::findOrCreate`, `HasRoles` trait, `RoleMiddleware` |
| Laravel Policies | Built-in | Model-level authorization | Already in use; 6 policy classes for all module models |
| Laravel Gates | Built-in | Non-model authorization | Already in use; `create-incident` gate in AppServiceProvider |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| Inertia shared props | @inertiajs/vue3 v2 | Share auth.roles to frontend | Already configured in HandleInertiaRequests |
| Vue computed + usePage | vue v3 | Frontend role checks | Already used in all module pages for `isAdmin`/`isEnforcer` |

### Alternatives Considered
None. This phase extends existing infrastructure; no new libraries needed.

## Architecture Patterns

### Recommended Changes by File Category

```
Changes needed:
├── database/seeders/RoleSeeder.php           # Add viewer role
├── app/Http/Requests/Admin/
│   ├── StoreUserRequest.php                  # Add 'viewer' to role validation
│   └── UpdateUserRequest.php                 # Add 'viewer' to role validation
├── app/Http/Controllers/Admin/
│   └── UserController.php                    # Add 'viewer' to roles prop
├── app/Providers/AppServiceProvider.php      # Deny viewer in create-incident gate
├── app/Policies/                             # Add viewer denial to create/update/delete
│   ├── CctvRequestPolicy.php
│   ├── ViolationPolicy.php
│   ├── AccidentPolicy.php
│   ├── ApprehensionPolicy.php
│   ├── WasteDisposalPolicy.php
│   └── ElectricalIncidentPolicy.php
├── app/Http/Controllers/
│   ├── DashboardController.php               # Route viewer to admin dashboard (not enforcer)
│   └── IncidentController.php                # Deny viewer access to create
├── routes/web.php                            # Extend middleware groups
├── resources/js/components/
│   ├── AppSidebar.vue                        # Add 'viewer' to permissions arrays
│   ├── NavUser.vue                           # Map 'viewer' -> 'LGU Viewer'
│   └── FloatingActionButton.vue              # Hide for viewer role
├── resources/js/layouts/app/
│   └── AppSidebarLayout.vue                  # Hide Ctrl+N for viewer
└── resources/js/pages/modules/               # Add isViewer checks in all 7 index pages
    ├── cctv-requests/Index.vue
    ├── violations/Index.vue
    ├── accidents/Index.vue
    ├── apprehensions/Index.vue
    ├── waste-disposals/Index.vue
    ├── electrical-incidents/Index.vue
    └── reports/Index.vue (no changes needed - read-only already)
```

### Pattern 1: Extend Middleware Pipe Syntax
**What:** Spatie RoleMiddleware uses pipe `|` for OR logic
**When to use:** Any route that viewer should access
**Example:**
```php
// Current:
Route::middleware(['role:admin|operator'])->group(function () {
    // reports routes
});

// Updated:
Route::middleware(['role:admin|operator|viewer'])->group(function () {
    // reports routes
});
```

**Recommendation for route structure:** Extend the existing middleware groups rather than creating new groups. The current structure is clean:
- Unauthenticated module index/export routes (inside `auth` group): Add `role:admin|operator|viewer` middleware to prevent viewer from accessing write routes (store/update) while keeping index/export open
- `role:admin|operator` group (reports): Extend to `role:admin|operator|viewer`
- `role:admin` group (admin + delete): Keep as-is

**Critical route observation:** Currently, module index routes (`/cctv-requests`, `/violations`, etc.) are inside the `auth` middleware group but have NO role middleware. Any authenticated user (admin, operator, enforcer) can access them. This means viewers will automatically be able to access them too. However, the write routes (`PUT`, `POST`, `DELETE`) need protection via policies (already in place) and the `create-incident` gate. No route middleware changes needed for module index/export routes.

Routes that DO need middleware changes:
- Reports group: `role:admin|operator` -> `role:admin|operator|viewer`
- Incidents create/store routes: Need `role:admin|operator|enforcer` middleware added (currently unprotected by role middleware, relying only on the `create-incident` gate)

### Pattern 2: Policy Viewer Denial
**What:** Add explicit viewer check to all policy write methods
**When to use:** All create/update/delete policy methods
**Example:**
```php
// In all 6 policies, add to update() and delete() methods:
public function update(User $user, Violation $violation): bool
{
    if ($user->hasRole('viewer')) {
        return false;
    }

    if ($user->hasRole('admin')) {
        return true;
    }
    // ... existing logic
}
```

**Recommendation:** Add `if ($user->hasRole('viewer')) { return false; }` as the FIRST check in every `update()` and `delete()` method across all 6 policies. This is explicit, readable, and follows the existing pattern where `hasRole('enforcer')` returns false.

For `CctvRequestPolicy`, also add viewer denial to `create()`, `approve()`, `close()`, and `submitForApproval()` methods.

### Pattern 3: Gate Denial for Incident Creation
**What:** Deny viewer in the `create-incident` gate
**When to use:** AppServiceProvider gate definition
**Example:**
```php
Gate::define('create-incident', function (User $user, string $type) {
    if ($user->hasRole('viewer')) {
        return false;
    }

    $enforcerTypes = ['vio-ovr', 'vio-no-ovr', 'apprehension'];

    if ($user->hasRole('enforcer')) {
        return in_array($type, $enforcerTypes);
    }

    return $user->hasRole('admin') || $user->hasRole('operator');
});
```

### Pattern 4: Frontend Role Check Extension
**What:** Add `isViewer` computed and use it to hide write UI elements
**When to use:** All module index pages that show edit/delete/action buttons
**Example:**
```typescript
// In each module Index.vue:
const isViewer = computed(() => authRoles.value.includes('viewer'));

function canEditRecord(record: SomeData): boolean {
    if (isViewer.value) return false;
    if (isAdmin.value) return true;
    // ... existing logic
}

function canDeleteRecord(): boolean {
    return isAdmin.value;  // Already correct -- only admin can delete
}
```

### Pattern 5: Role Display Label Mapping
**What:** Map internal role name to display label in NavUser
**When to use:** NavUser.vue displayRole computed
**Example:**
```typescript
const displayRole = computed(() => {
    if (roles.value.includes('admin')) return 'Admin';
    if (roles.value.includes('operator')) return 'Operator';
    if (roles.value.includes('enforcer')) return 'Enforcer';
    if (roles.value.includes('viewer')) return 'LGU Viewer';
    return 'User';
});
```

### Pattern 6: Dashboard Routing for Viewer
**What:** DashboardController currently routes enforcers to a special EnforcerDashboard -- viewers should get the full admin dashboard
**When to use:** DashboardController index method
**Example:**
```php
public function index(Request $request, DashboardService $service): Response
{
    $user = $request->user();

    if ($user->hasRole('enforcer')) {
        return $this->enforcerDashboard($user);
    }

    // Admin, operator, AND viewer all get the full dashboard
    return $this->adminDashboard($request, $service);
}
```
No change needed here -- the current code already falls through to `adminDashboard` for any non-enforcer role. Viewer will naturally get the full dashboard.

### Anti-Patterns to Avoid
- **Adding a new middleware group for viewer:** Don't create `role:viewer` middleware groups. Extend existing pipe syntax instead.
- **Checking viewer in before() policy method:** Don't add a `before()` method that grants super-admin access based on role. The current pattern of checking per-method is more explicit and maintainable.
- **Creating a ViewerMiddleware:** Don't create custom middleware. Spatie's RoleMiddleware handles everything needed.
- **Modifying HandleInertiaRequests for viewer-specific props:** The existing shared props (`auth.roles`, `moduleCounts`) already work for viewer. No changes needed.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Role management | Custom role tables/logic | Spatie laravel-permission `Role::findOrCreate` | Already integrated; roles cached; middleware registered |
| Route protection | Custom middleware checking viewer role | Spatie `RoleMiddleware` with pipe syntax | Already configured in bootstrap/app.php |
| Model authorization | Inline controller checks | Laravel Policies | Already have 6 policies; consistent pattern |
| Frontend role gating | Custom Vuex/Pinia state | Inertia shared props `auth.roles` | Already flows from HandleInertiaRequests |

**Key insight:** This phase requires zero new infrastructure. Every integration point already exists and follows consistent patterns.

## Common Pitfalls

### Pitfall 1: Forgetting Module Index Routes Have No Role Middleware
**What goes wrong:** Assuming all routes need middleware changes for viewer access
**Why it happens:** The module index/export routes (`/cctv-requests`, `/violations`, etc.) are inside the `auth` group but have no `role:` middleware
**How to avoid:** Only add middleware to routes that NEED restriction. The index/export routes already allow any authenticated user. Focus middleware changes on the reports group only.
**Warning signs:** Adding unnecessary `role:admin|operator|viewer` to routes that already have no role restriction

### Pitfall 2: Forgetting PUT/POST/DELETE Routes for Incident Creation
**What goes wrong:** Viewer can access the incident create page because `/incidents/create` has no role middleware
**Why it happens:** Currently relies on the `create-incident` gate which only checks at form submission, not page load
**How to avoid:** Add explicit `role:admin|operator|enforcer` middleware to the `incidents.create` and `incidents.store` routes, AND update the gate to deny viewers
**Warning signs:** Viewer navigating to `/incidents/create` and seeing the form (even though submission would fail)

### Pitfall 3: Role Validation in StoreUserRequest/UpdateUserRequest
**What goes wrong:** Admin cannot assign "viewer" role because form request validates `'in:admin,operator,enforcer'`
**Why it happens:** Role validation list is hardcoded and must be updated
**How to avoid:** Add 'viewer' to the `in:` rule in both StoreUserRequest and UpdateUserRequest
**Warning signs:** "The selected role is invalid" error when trying to create a viewer user

### Pitfall 4: UserController Roles Prop Not Including Viewer
**What goes wrong:** Viewer role doesn't appear in the admin user management dropdown
**Why it happens:** UserController::index hardcodes `'roles' => ['admin', 'operator', 'enforcer']`
**How to avoid:** Add 'viewer' to the roles array in UserController::index
**Warning signs:** Admin cannot see "Viewer" option in role dropdown when creating/editing users

### Pitfall 5: Missing `canSubmitForApproval`/`canClose`/`canApprove` Viewer Checks
**What goes wrong:** In CCTV Requests index, viewer could see Submit/Approve/Close buttons
**Why it happens:** These functions check status but don't check if user is a viewer
**How to avoid:** Add viewer denial to ALL action helper functions in the CCTV Requests Index.vue, not just `canEditRecord`
**Warning signs:** Viewer seeing action buttons that non-admin/non-operator shouldn't see

### Pitfall 6: AppSidebar "Log Incident" Button Visible to Viewer
**What goes wrong:** The "Log Incident" link in the sidebar header has no role filtering
**Why it happens:** It's outside the `filteredSections` computed and has no `permissions` check
**How to avoid:** Wrap the "Log Incident" sidebar button in a role check (hide for viewers)
**Warning signs:** Viewer seeing "Log Incident" in sidebar

### Pitfall 7: Sidebar CCTV Requests Permission Array
**What goes wrong:** Viewer cannot see CCTV Requests in sidebar
**Why it happens:** CCTV Requests has `permissions: ['admin', 'operator']` -- viewer not included
**How to avoid:** Add 'viewer' to ALL module nav item permission arrays including CCTV Requests
**Warning signs:** Viewer sees incomplete sidebar

## Code Examples

### Seeder Update
```php
// database/seeders/RoleSeeder.php
public function run(): void
{
    app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');
}
```

### Route Middleware Update
```php
// routes/web.php - Key changes:

// Add role middleware to incident create/store (deny viewer)
Route::middleware(['role:admin|operator|enforcer'])->group(function () {
    Route::get('incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
    Route::post('incidents', [IncidentController::class, 'store'])->name('incidents.store');
});

// Extend reports to include viewer
Route::middleware(['role:admin|operator|viewer'])->group(function () {
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    // ... other report routes
});
```

### Sidebar Permissions Update
```typescript
// resources/js/components/AppSidebar.vue
// Add 'viewer' to every module permission array:
{
    title: 'CCTV Requests',
    href: '/cctv-requests',
    icon: Video,
    permissions: ['admin', 'operator', 'viewer'],
},
// ... same for all Monitoring items and Reports
```

### FloatingActionButton Hide for Viewer
```typescript
// resources/js/components/FloatingActionButton.vue
const page = usePage();
const authRoles = computed(() => (page.props.auth as { roles: string[] }).roles);
const isViewer = computed(() => authRoles.value.includes('viewer'));
const isOnCreatePage = computed(() => page.url.startsWith('/incidents/create'));

// In template:
// <button v-if="!isOnCreatePage && !isViewer" ...>
```

### Module Index Page Viewer Check
```typescript
// Pattern for ALL module index pages (cctv-requests, violations, etc.):
const isViewer = computed(() => authRoles.value.includes('viewer'));

function canEditRecord(record: SomeType): boolean {
    if (isViewer.value) return false;
    // ... existing logic
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| 3 roles (admin/operator/enforcer) | 4 roles (+viewer) | Phase 13 | New read-only role for LGU officials |

**No deprecations or outdated patterns.** The existing codebase patterns (Spatie middleware, Laravel policies, Inertia shared props) are all current and well-suited for this extension.

## Open Questions

1. **Module write routes (PUT/store) rely on policies rather than middleware**
   - What we know: PUT routes for modules have no role middleware; policies handle authorization
   - What's unclear: Whether we should add explicit role middleware to PUT routes or continue relying on policies
   - Recommendation: Keep relying on policies for PUT routes (consistent with existing pattern). Add explicit middleware only for the incident create/store routes where viewer shouldn't even see the page.

2. **Sidebar "Log Incident" button role gating**
   - What we know: The button is hardcoded in AppSidebar.vue outside the filtered sections
   - What's unclear: Best approach -- add inline role check or make it part of filtered sections
   - Recommendation: Add inline `v-if` role check since this is a special standalone button, not a regular nav item. Check for `!roles.includes('viewer')` or equivalently check for roles that CAN create.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=ViewerRole` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements to Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| VIEW-01 | Viewer can access all 7 module index pages | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-02 | Viewer can access dashboard (full, not enforcer) | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-03 | Viewer can access reports page | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-04 | Viewer can access export routes | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-05 | Viewer CANNOT create incidents | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-06 | Viewer CANNOT update records | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-07 | Viewer CANNOT delete records | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-08 | Viewer CANNOT access admin pages | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-09 | Viewer CANNOT access audit log | feature | `php artisan test --compact --filter=ViewerAccessTest` | No - Wave 0 |
| VIEW-10 | Admin can create user with viewer role | feature | `php artisan test --compact --filter=UserManagementTest` | Partially (existing test, needs extension) |
| VIEW-11 | Existing roles still work correctly (regression) | feature | `php artisan test --compact --filter=NavigationTest` | Partially (existing test) |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=ViewerAccessTest`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/ViewerAccessTest.php` -- covers VIEW-01 through VIEW-09
- [ ] Update `tests/Feature/Admin/UserManagementTest.php` -- covers VIEW-10
- [ ] Update `tests/Feature/NavigationTest.php` -- covers VIEW-11 regression

## Sources

### Primary (HIGH confidence)
- **Codebase analysis** - Direct inspection of all 6 policies, routes/web.php, AppSidebar.vue, NavUser.vue, FloatingActionButton.vue, AppSidebarLayout.vue, DashboardController.php, IncidentController.php, UserController.php, StoreUserRequest.php, UpdateUserRequest.php, RoleSeeder.php, HandleInertiaRequests.php
- **Existing test patterns** - NavigationTest.php, OwnershipEnforcementTest.php, UserManagementTest.php demonstrate established role-testing patterns

### Secondary (MEDIUM confidence)
- Spatie laravel-permission documentation - `Role::findOrCreate`, `hasRole()`, `RoleMiddleware` pipe syntax (verified against existing codebase usage)

### Tertiary (LOW confidence)
None -- all findings verified against codebase.

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - No new libraries; extending existing Spatie + Laravel patterns
- Architecture: HIGH - All integration points identified and verified in codebase
- Pitfalls: HIGH - All 7 pitfalls identified from direct code analysis of actual files
- Test approach: HIGH - Follows established Pest patterns from existing test suite

**Research date:** 2026-03-08
**Valid until:** Indefinitely (no external dependencies or version-sensitive findings)
