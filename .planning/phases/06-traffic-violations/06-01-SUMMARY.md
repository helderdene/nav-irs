---
phase: 06-traffic-violations
plan: 01
subsystem: api
tags: [laravel, inertia, violations, export, excel, spatie-medialibrary, policy]

# Dependency graph
requires:
  - phase: 01-foundation
    provides: Violation model, ViolationFactory, ViolationOutcome enum, database schema, media collections
  - phase: 04-cctv-requests
    provides: Controller pattern (index/update/export), CctvRequestExport pattern, CctvRequestPolicy pattern
provides:
  - ViolationController with tabbed index, update, and two export endpoints
  - Violation model with VIOLATION_TYPES, VEHICLE_TYPES constants and scopeFiltered scope
  - ViolationPolicy for update authorization
  - ViolationWithOvrExport and ViolationNoOvrExport Excel export classes
  - UpdateViolationRequest form request (excludes doc_number and has_ovr)
  - Split sidebar badge counts (violationsWithOvr, violationsWithoutOvr)
  - TypeScript ViolationData and ViolationPageProps types
  - Placeholder Index.vue for frontend development in Plan 06-02
affects: [06-02-frontend, sidebar-badges]

# Tech tracking
tech-stack:
  added: []
  patterns: [tabbed-index-via-query-param, split-badge-counts, photo-add-only-update]

key-files:
  created:
    - app/Http/Controllers/ViolationController.php
    - app/Http/Requests/Violation/UpdateViolationRequest.php
    - app/Policies/ViolationPolicy.php
    - app/Exports/ViolationWithOvrExport.php
    - app/Exports/ViolationNoOvrExport.php
    - resources/js/pages/modules/violations/Index.vue
    - resources/js/types/violation.ts
    - tests/Feature/ViolationTest.php
    - tests/Feature/ViolationExportTest.php
  modified:
    - app/Models/Violation.php
    - routes/web.php
    - app/Http/Middleware/HandleInertiaRequests.php
    - tests/Feature/NavigationTest.php
    - tests/Feature/PlaceholderPageTest.php

key-decisions:
  - "Operator update authorization always-true for now; ownership enforcement deferred to Phase 11 (ADMN-06)"
  - "Split moduleCounts.violations into violationsWithOvr and violationsWithoutOvr for per-tab sidebar badges"
  - "doc_number and has_ovr excluded from UpdateViolationRequest (read-only after creation)"

patterns-established:
  - "Tabbed index: single controller method with tab query param filtering has_ovr boolean"
  - "Photo add-only update: extract photo fields from validated data, addMedia to collections, never remove"
  - "Split export endpoints: separate export classes per tab variant with shared filter structure"

requirements-completed: [VOVR-01, VOVR-02, VOVR-03, VOVR-04, VOVR-05, VOVR-06, VOVR-07, VNOV-01, VNOV-02, VNOV-03, VNOV-04]

# Metrics
duration: 5min
completed: 2026-03-08
---

# Phase 6 Plan 1: Violations Backend Summary

**Violation controller with tabbed index (with-OVR/without-OVR via query param), photo-adding update, two Excel export endpoints, model scopes/constants, and 25 passing feature tests**

## Performance

- **Duration:** 5 min
- **Started:** 2026-03-07T21:41:32Z
- **Completed:** 2026-03-07T21:47:13Z
- **Tasks:** 1
- **Files modified:** 14

## Accomplishments
- ViolationController serves tabbed index with has_ovr filtering, sorting, pagination, and media URL appending
- Update endpoint handles field updates and photo additions via Spatie MediaLibrary (add-only, never remove)
- Two separate Excel export endpoints (with-OVR and without-OVR) respecting filter state
- Violation model enhanced with 21 VIOLATION_TYPES, 12 VEHICLE_TYPES, and scopeFiltered query scope
- 25 feature tests covering all index, update, export, authorization, and edge case behaviors

## Task Commits

Each task was committed atomically:

1. **Task 1: Violation model enhancements, controller, form request, policy, exports, routes, and feature tests** - `1df294c` (feat)

## Files Created/Modified
- `app/Http/Controllers/ViolationController.php` - Index with tabbed has_ovr filter, update with photo handling, two export endpoints
- `app/Http/Requests/Violation/UpdateViolationRequest.php` - Validation rules excluding doc_number and has_ovr
- `app/Policies/ViolationPolicy.php` - viewAny and update authorization (admin/operator always true)
- `app/Exports/ViolationWithOvrExport.php` - Excel export for with-OVR violations with 10-column headings
- `app/Exports/ViolationNoOvrExport.php` - Excel export for without-OVR violations with outcome/action_taken columns
- `app/Models/Violation.php` - Added VIOLATION_TYPES, VEHICLE_TYPES constants and scopeFiltered scope
- `routes/web.php` - Replaced Coming Soon placeholder with 4 controller routes
- `app/Http/Middleware/HandleInertiaRequests.php` - Split violations count into violationsWithOvr/violationsWithoutOvr
- `resources/js/pages/modules/violations/Index.vue` - Placeholder page for Inertia rendering
- `resources/js/types/violation.ts` - ViolationData and ViolationPageProps TypeScript interfaces
- `tests/Feature/ViolationTest.php` - 18 feature tests for index, update, authorization
- `tests/Feature/ViolationExportTest.php` - 7 feature tests for both export endpoints
- `tests/Feature/NavigationTest.php` - Updated module counts assertion for split badge keys
- `tests/Feature/PlaceholderPageTest.php` - Removed violations from placeholder routes list

## Decisions Made
- Operator update authorization always-true for now; ownership enforcement deferred to Phase 11 (ADMN-06)
- Split moduleCounts.violations into violationsWithOvr and violationsWithoutOvr for per-tab sidebar badges
- doc_number and has_ovr excluded from UpdateViolationRequest (read-only after creation per user decision)

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Updated NavigationTest for split badge counts**
- **Found during:** Task 1 (full test suite regression check)
- **Issue:** NavigationTest asserted `moduleCounts.violations` which no longer exists after splitting into violationsWithOvr/violationsWithoutOvr
- **Fix:** Updated assertion to check both new keys
- **Files modified:** tests/Feature/NavigationTest.php
- **Verification:** Full test suite passes
- **Committed in:** 1df294c (part of task commit)

**2. [Rule 1 - Bug] Updated PlaceholderPageTest for violations route change**
- **Found during:** Task 1 (full test suite regression check)
- **Issue:** PlaceholderPageTest expected /violations to render ComingSoon but it now renders violations/Index
- **Fix:** Changed test to use /accidents as the placeholder example, removed /violations from placeholder routes list
- **Files modified:** tests/Feature/PlaceholderPageTest.php
- **Verification:** Full test suite passes
- **Committed in:** 1df294c (part of task commit)

---

**Total deviations:** 2 auto-fixed (2 bugs from current task changes)
**Impact on plan:** Both fixes necessary for test suite correctness. No scope creep.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Backend API fully operational for Plan 06-02 frontend implementation
- Placeholder Index.vue ready to be replaced with full tabbed UI
- TypeScript types defined for frontend consumption
- All 149 tests pass (no regressions)

---
*Phase: 06-traffic-violations*
*Completed: 2026-03-08*
