---
phase: 13-add-viewer-role-for-lgu-administrative-users
plan: 01
subsystem: auth
tags: [spatie-permission, rbac, policies, gates, middleware, viewer-role]

# Dependency graph
requires:
  - phase: 01-foundation-data-layer
    provides: Spatie laravel-permission RBAC infrastructure, RoleSeeder, policies
  - phase: 11-admin-management
    provides: User management CRUD, ownership enforcement in policies
provides:
  - Viewer role seeded in database
  - All 6 policies deny viewer on write operations (create/update/approve/close)
  - create-incident gate denies viewer
  - Route middleware protects incidents/create from viewer
  - Reports routes extended to include viewer access
  - Admin can create/update users with viewer role
  - Comprehensive viewer access test suite
affects: [13-02-PLAN]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - "Viewer denial as first check in policy methods: if ($user->hasRole('viewer')) { return false; }"
    - "Route middleware exclusion pattern: role:admin|operator|enforcer to exclude viewer from write routes"

key-files:
  created:
    - tests/Feature/ViewerAccessTest.php
  modified:
    - database/seeders/RoleSeeder.php
    - app/Providers/AppServiceProvider.php
    - app/Policies/CctvRequestPolicy.php
    - app/Policies/ViolationPolicy.php
    - app/Policies/AccidentPolicy.php
    - app/Policies/ApprehensionPolicy.php
    - app/Policies/WasteDisposalPolicy.php
    - app/Policies/ElectricalIncidentPolicy.php
    - routes/web.php
    - app/Http/Requests/Admin/StoreUserRequest.php
    - app/Http/Requests/Admin/UpdateUserRequest.php
    - app/Http/Controllers/Admin/UserController.php
    - tests/Feature/NavigationTest.php
    - tests/Feature/Admin/UserManagementTest.php
    - tests/Feature/Auth/RoleAssignmentTest.php

key-decisions:
  - "Added viewer denial as FIRST check in policy update/create/approve/close methods for explicit deny-first pattern"
  - "Protected incidents/create and incidents/store with role:admin|operator|enforcer middleware (belt-and-suspenders with gate)"
  - "Extended reports middleware to role:admin|operator|viewer (viewer can access reports and exports)"
  - "DashboardController already routes non-enforcer users to full dashboard -- no changes needed"

patterns-established:
  - "Viewer denial pattern: hasRole('viewer') return false as first check in all write policy methods"

requirements-completed: [VIEW-01, VIEW-02, VIEW-03, VIEW-04, VIEW-05, VIEW-06, VIEW-07, VIEW-08, VIEW-09, VIEW-10, VIEW-11]

# Metrics
duration: 6min
completed: 2026-03-08
---

# Phase 13 Plan 01: Viewer Role Backend Summary

**Viewer role with full read-only access via Spatie permission, policy-level write denial in all 6 modules, gate denial for incident creation, and route middleware exclusion**

## Performance

- **Duration:** 6 min
- **Started:** 2026-03-08T13:55:07Z
- **Completed:** 2026-03-08T14:01:48Z
- **Tasks:** 2
- **Files modified:** 16

## Accomplishments
- Viewer role seeded and integrated into all authorization layers (policies, gates, route middleware)
- All 6 module policies explicitly deny viewer on create/update/approve/close operations
- Comprehensive test suite (ViewerAccessTest) verifying all 11 VIEW requirements
- Admin can create viewer accounts via existing user management interface

## Task Commits

Each task was committed atomically:

1. **Task 1: Seed viewer role, update policies and gate, protect routes** - `d842a29` (feat)
2. **Task 2: Create comprehensive viewer access tests** - `8116422` (test)

## Files Created/Modified
- `database/seeders/RoleSeeder.php` - Added viewer role via findOrCreate
- `app/Providers/AppServiceProvider.php` - Added viewer denial in create-incident gate
- `app/Policies/CctvRequestPolicy.php` - Added viewer denial to create, update, approve, close methods
- `app/Policies/ViolationPolicy.php` - Added viewer denial to update method
- `app/Policies/AccidentPolicy.php` - Added viewer denial to update method
- `app/Policies/ApprehensionPolicy.php` - Added viewer denial to update method
- `app/Policies/WasteDisposalPolicy.php` - Added viewer denial to update method
- `app/Policies/ElectricalIncidentPolicy.php` - Added viewer denial to update method
- `routes/web.php` - Protected incidents/create with role middleware, extended reports to include viewer
- `app/Http/Requests/Admin/StoreUserRequest.php` - Added viewer to role validation
- `app/Http/Requests/Admin/UpdateUserRequest.php` - Added viewer to role validation
- `app/Http/Controllers/Admin/UserController.php` - Added viewer to roles prop
- `tests/Feature/ViewerAccessTest.php` - 10 tests covering all viewer access rules
- `tests/Feature/NavigationTest.php` - Added viewer admin denial and module access tests
- `tests/Feature/Admin/UserManagementTest.php` - Added viewer role creation test, updated roles count
- `tests/Feature/Auth/RoleAssignmentTest.php` - Updated role count from 3 to 4

## Decisions Made
- Added viewer denial as FIRST check in policy methods (before admin check) for explicit deny-first pattern
- DashboardController already falls through to adminDashboard for non-enforcer roles -- no changes needed for viewer to get full dashboard
- Protected incidents/create and incidents/store with role:admin|operator|enforcer middleware as belt-and-suspenders with gate
- Extended reports middleware to role:admin|operator|viewer so viewer can access reports and export data

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Updated RoleAssignmentTest to expect 4 roles instead of 3**
- **Found during:** Task 2 (test verification)
- **Issue:** Existing test asserted exactly 3 roles after seeding, now fails with viewer role added
- **Fix:** Changed assertion from 3 to 4 roles and added 'viewer' to expected roles array
- **Files modified:** tests/Feature/Auth/RoleAssignmentTest.php
- **Verification:** Full test suite passes (247 tests, 1516 assertions)
- **Committed in:** 8116422 (Task 2 commit)

---

**Total deviations:** 1 auto-fixed (1 bug)
**Impact on plan:** Necessary correction to pre-existing test. No scope creep.

## Issues Encountered
- Form request validation runs before Gate::authorize() in controllers, so test data for PUT routes needed all required fields to reach the policy check (not a bug, just required careful test data setup)

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Backend infrastructure complete for viewer role
- Ready for Plan 13-02 (frontend): sidebar permissions, FAB hiding, NavUser label mapping, module page isViewer checks

---
*Phase: 13-add-viewer-role-for-lgu-administrative-users*
*Completed: 2026-03-08*
