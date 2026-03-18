---
phase: 22-category-type-admin
plan: 01
subsystem: api
tags: [laravel, controllers, form-requests, pest, inertia, crud, admin]

# Dependency graph
requires:
  - phase: 21-schema-foundation
    provides: IncidentCategory and IncidentType models with factories
provides:
  - IncidentCategoryController with CRUD + reorder (5 endpoints)
  - IncidentTypeController with CRUD + toggleActive + clone + reorder (5 endpoints)
  - 4 FormRequest validation classes with color/role enforcement
  - 10 admin routes under role:admin middleware
  - TypeScript interfaces for AdminIncidentCategory, AdminIncidentType, FieldSchemaEntry
  - IncidentType slug uniqueness with counter suffix
affects: [22-03-PLAN.md, phase-23, phase-24]

# Tech tracking
tech-stack:
  added: []
  patterns: [admin controller CRUD pattern with FormRequest validation, reorder via PATCH with ordered ID array, clone with deep copy and null doc_number fields]

key-files:
  created:
    - app/Http/Controllers/Admin/IncidentCategoryController.php
    - app/Http/Controllers/Admin/IncidentTypeController.php
    - app/Http/Requests/Admin/StoreIncidentCategoryRequest.php
    - app/Http/Requests/Admin/UpdateIncidentCategoryRequest.php
    - app/Http/Requests/Admin/StoreIncidentTypeRequest.php
    - app/Http/Requests/Admin/UpdateIncidentTypeRequest.php
    - resources/js/pages/admin/incident-types/Index.vue
    - tests/Feature/Admin/IncidentCategoryManagementTest.php
    - tests/Feature/Admin/IncidentTypeManagementTest.php
  modified:
    - app/Models/IncidentType.php
    - routes/web.php
    - resources/js/types/admin.ts

key-decisions:
  - "Default field_schema to empty array and is_active to true when creating incident types via API"
  - "Slug uniqueness uses withTrashed() to prevent conflicts with soft-deleted records"
  - "Placeholder Vue page created for incident-types admin to support Inertia tests (full UI in Plan 03)"

patterns-established:
  - "Reorder pattern: PATCH endpoint with ordered array of IDs, updating sort_order from array index"
  - "Clone pattern: deep copy via json_decode(json_encode()) for JSON fields, null out doc_number fields"
  - "Delete guard pattern: check relationship exists before deleting, return error flash if blocked"

requirements-completed: [CAT-01, CAT-02, CAT-03, TYPE-01, TYPE-02, TYPE-03, TYPE-04, TYPE-05]

# Metrics
duration: 6min
completed: 2026-03-18
---

# Phase 22 Plan 01: Category & Type Admin Backend Summary

**Full CRUD + reorder + toggle + clone backend with 10 admin routes, 4 FormRequest validators, and 17 passing Pest tests (86 assertions)**

## Performance

- **Duration:** 6 min
- **Started:** 2026-03-18T08:29:44Z
- **Completed:** 2026-03-18T08:36:13Z
- **Tasks:** 1 (TDD: RED + GREEN)
- **Files modified:** 12

## Accomplishments
- IncidentCategoryController with index (Inertia), store, update, destroy (with type guard), reorder
- IncidentTypeController with store, update, toggleActive, clone (deep copy with null doc_number), reorder
- 4 FormRequest classes enforcing name uniqueness, valid color palette (12 colors), valid role values (4 roles)
- IncidentType slug uniqueness with counter suffix (-2, -3, etc.) checking withTrashed()
- 17 Pest tests covering auth guard, CRUD, validation, delete guard, reorder, toggle, clone, and slug uniqueness

## Task Commits

Each task was committed atomically (TDD flow):

1. **Task 1 RED: Failing tests** - `9c16ecd` (test)
2. **Task 1 GREEN: Implementation** - `810618a` (feat, bundled with 22-02 docs commit)

## Files Created/Modified
- `app/Http/Controllers/Admin/IncidentCategoryController.php` - Category CRUD + reorder with sort_order auto-assignment
- `app/Http/Controllers/Admin/IncidentTypeController.php` - Type CRUD + toggleActive + clone + reorder
- `app/Http/Requests/Admin/StoreIncidentCategoryRequest.php` - Name unique, color from 12 valid values
- `app/Http/Requests/Admin/UpdateIncidentCategoryRequest.php` - Same rules with unique ignore for current record
- `app/Http/Requests/Admin/StoreIncidentTypeRequest.php` - Roles from 4 valid values, category exists check
- `app/Http/Requests/Admin/UpdateIncidentTypeRequest.php` - Partial update with 'sometimes' validation
- `app/Models/IncidentType.php` - Enhanced booted() with slug counter uniqueness using withTrashed()
- `routes/web.php` - 10 new routes inside role:admin middleware group
- `resources/js/types/admin.ts` - AdminIncidentCategory, AdminIncidentType, FieldSchemaEntry interfaces
- `resources/js/pages/admin/incident-types/Index.vue` - Placeholder Vue page for Inertia rendering
- `tests/Feature/Admin/IncidentCategoryManagementTest.php` - 9 category tests
- `tests/Feature/Admin/IncidentTypeManagementTest.php` - 8 type tests

## Decisions Made
- Default field_schema to `[]` and is_active to `true` when creating types via API (field_schema is NOT NULL in DB)
- Slug uniqueness checks withTrashed() to prevent conflicts with soft-deleted records
- Created placeholder Vue page to satisfy Vite manifest for Inertia tests (Plan 03 builds full UI)

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Created placeholder Vue page for Inertia test rendering**
- **Found during:** Task 1 GREEN (test execution)
- **Issue:** Inertia tests for the index route returned 500 because `admin/incident-types/Index.vue` didn't exist in the Vite manifest
- **Fix:** Created a minimal placeholder Vue page with props typing and ran `npm run build`
- **Files modified:** `resources/js/pages/admin/incident-types/Index.vue`
- **Verification:** Tests pass with 200 status
- **Committed in:** `810618a`

**2. [Rule 1 - Bug] Added field_schema default for incident type creation**
- **Found during:** Task 1 GREEN (test execution)
- **Issue:** Creating incident type via store endpoint failed with NOT NULL constraint on field_schema column
- **Fix:** Added `$validated['field_schema'] = $validated['field_schema'] ?? []` and `is_active` default in controller, added `field_schema` as optional validation rule
- **Files modified:** `app/Http/Controllers/Admin/IncidentTypeController.php`, `app/Http/Requests/Admin/StoreIncidentTypeRequest.php`
- **Verification:** Store test passes, type created with empty field_schema array
- **Committed in:** `810618a`

---

**Total deviations:** 2 auto-fixed (1 blocking, 1 bug)
**Impact on plan:** Both auto-fixes necessary for test execution. No scope creep.

## Issues Encountered
None beyond the auto-fixed deviations above.

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- All 10 admin routes registered and functional
- Wayfinder can generate TypeScript route functions from these routes
- Plan 03 can build the full tree page UI against these working endpoints
- TypeScript interfaces ready for frontend component props

## Self-Check: PASSED

All 10 created files verified on disk. Both commit hashes (9c16ecd, 810618a) verified in git log. 17 tests pass with 86 assertions.

---
*Phase: 22-category-type-admin*
*Completed: 2026-03-18*
