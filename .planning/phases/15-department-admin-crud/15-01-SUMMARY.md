---
phase: 15-department-admin-crud
plan: 01
subsystem: database, api
tags: [eloquent, inertia, spatie-activity-log, pest, form-request, soft-deletes]

# Dependency graph
requires: []
provides:
  - Department Eloquent model with SoftDeletes and LogsActivity
  - departments table with name, abbreviation, phone, head_name, description, is_active
  - DepartmentFactory for test data generation
  - DepartmentController with index (search + status filter), store, update endpoints
  - StoreDepartmentRequest and UpdateDepartmentRequest with unique constraints
  - 3 admin routes: admin.departments.index, admin.departments.store, admin.departments.update
  - 7 Pest feature tests covering all ASGN-01 behaviors
affects: [15-02-frontend, 16-ticket-data-model, 18-ticket-management-ui]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - "Department CRUD follows Barangay pattern (clone and adapt)"
    - "No destroy route - deactivate only via is_active toggle"
    - "Status filter on index using active/inactive query parameter"

key-files:
  created:
    - app/Models/Department.php
    - database/migrations/2026_03_16_025438_create_departments_table.php
    - database/factories/DepartmentFactory.php
    - app/Http/Controllers/Admin/DepartmentController.php
    - app/Http/Requests/Admin/StoreDepartmentRequest.php
    - app/Http/Requests/Admin/UpdateDepartmentRequest.php
    - resources/js/pages/admin/departments/Index.vue
    - tests/Feature/Admin/DepartmentManagementTest.php
  modified:
    - routes/web.php

key-decisions:
  - "No destroy route or method - departments are deactivated only via is_active toggle"
  - "Search filter matches both name and abbreviation fields"
  - "Stub Vue page created for Vite manifest compatibility; full implementation deferred to Plan 15-02"

patterns-established:
  - "Department admin CRUD: clone of Barangay pattern with status filter instead of zone filter"

requirements-completed: [ASGN-01]

# Metrics
duration: 5min
completed: 2026-03-16
---

# Phase 15 Plan 01: Department Backend CRUD Summary

**Department model, migration, factory, controller with search+status filtering, form requests with unique constraints, 3 admin routes, and 7 Pest feature tests**

## Performance

- **Duration:** 5 min
- **Started:** 2026-03-15T18:53:58Z
- **Completed:** 2026-03-15T18:59:09Z
- **Tasks:** 1 (TDD: RED + GREEN)
- **Files modified:** 9

## Accomplishments
- Department Eloquent model with SoftDeletes, LogsActivity, and boolean is_active cast
- Migration creating departments table with unique name and abbreviation constraints
- DepartmentController with index (search by name/abbreviation, filter by active/inactive status), store, and update -- no destroy
- StoreDepartmentRequest and UpdateDepartmentRequest with ignore-self unique validation
- 3 routes under admin middleware group
- All 7 Pest feature tests pass: non-admin rejection, list, create, update, deactivate, duplicate name, duplicate abbreviation

## Task Commits

Each task was committed atomically (TDD flow):

1. **Task 1 RED: Failing tests** - `ce68351` (test)
2. **Task 1 GREEN: Implementation** - `97d18c2` (feat)

## Files Created/Modified
- `app/Models/Department.php` - Department model with HasFactory, LogsActivity, SoftDeletes
- `database/migrations/2026_03_16_025438_create_departments_table.php` - departments table schema
- `database/factories/DepartmentFactory.php` - Factory for test data generation
- `app/Http/Controllers/Admin/DepartmentController.php` - index, store, update actions
- `app/Http/Requests/Admin/StoreDepartmentRequest.php` - Validation for department creation
- `app/Http/Requests/Admin/UpdateDepartmentRequest.php` - Validation with ignore-self unique
- `routes/web.php` - Added 3 department routes under admin middleware
- `resources/js/pages/admin/departments/Index.vue` - Stub Vue page (full implementation in 15-02)
- `tests/Feature/Admin/DepartmentManagementTest.php` - 7 feature tests for ASGN-01

## Decisions Made
- No destroy route or method -- departments are deactivated only via is_active toggle (user decision from context)
- Search filter matches both name and abbreviation fields using orWhere
- Created stub Vue page for Vite manifest compatibility so tests can pass; full implementation deferred to Plan 15-02

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Created stub Vue page for Vite manifest**
- **Found during:** Task 1 GREEN phase (test run)
- **Issue:** Inertia test `assertInertia` triggers full response rendering which requires the Vue page in the Vite manifest. The page does not exist yet (Plan 15-02 scope).
- **Fix:** Created minimal stub `resources/js/pages/admin/departments/Index.vue` and ran `npm run build` to include it in the manifest.
- **Files modified:** `resources/js/pages/admin/departments/Index.vue`
- **Verification:** All 7 tests pass after build
- **Committed in:** `97d18c2` (Task 1 GREEN commit)

---

**Total deviations:** 1 auto-fixed (1 blocking)
**Impact on plan:** Necessary for test execution. Stub page will be replaced by full implementation in Plan 15-02. No scope creep.

## Issues Encountered
- Pre-existing memory exhaustion in export/zip tests (unrelated to this plan's changes) -- does not affect department tests or any other admin tests

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Backend is complete and tested; Plan 15-02 can build the full Vue page, TypeScript type, and sidebar entry
- Department model and factory are available for Phase 16 (ticket data model) which needs departments for FK references

## Self-Check: PASSED

- All 8 created files verified present on disk
- Commit `ce68351` (RED) verified in git log
- Commit `97d18c2` (GREEN) verified in git log
- All 7 Pest tests pass
- 3 routes confirmed via `php artisan route:list`

---
*Phase: 15-department-admin-crud*
*Completed: 2026-03-16*
