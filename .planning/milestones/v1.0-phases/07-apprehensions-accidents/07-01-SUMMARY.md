---
phase: 07-apprehensions-accidents
plan: 01
subsystem: api
tags: [eloquent, inertia, excel-export, media-library, policy, form-request]

# Dependency graph
requires:
  - phase: 06-traffic-violations
    provides: ViolationController/ViolationTest patterns, Violation model with scopeFiltered, ViolationExport pattern
  - phase: 05-unified-entry-form
    provides: Incident creation flow that populates both apprehensions and accidents tables
  - phase: 03-shared-components
    provides: StatusBadge component with CVA variants
provides:
  - ApprehensionController with index/update/export endpoints
  - AccidentController with index/update/export endpoints
  - Apprehension and Accident scopeFiltered model scopes
  - ApprehensionExport and AccidentExport classes
  - ApprehensionPolicy and AccidentPolicy
  - TypeScript ApprehensionData/AccidentData interfaces
  - StatusBadge individual/pedestrian/passenger variants
  - Placeholder Index.vue pages for both modules
affects: [07-02-frontend, 09-dashboard, 10-reports]

# Tech tracking
tech-stack:
  added: []
  patterns: [module-backend-pattern reused from Phase 6 violations for apprehensions and accidents]

key-files:
  created:
    - app/Http/Controllers/ApprehensionController.php
    - app/Http/Controllers/AccidentController.php
    - app/Http/Requests/Apprehension/UpdateApprehensionRequest.php
    - app/Http/Requests/Accident/UpdateAccidentRequest.php
    - app/Policies/ApprehensionPolicy.php
    - app/Policies/AccidentPolicy.php
    - app/Exports/ApprehensionExport.php
    - app/Exports/AccidentExport.php
    - resources/js/types/apprehension.ts
    - resources/js/types/accident.ts
    - resources/js/pages/modules/apprehensions/Index.vue
    - resources/js/pages/modules/accidents/Index.vue
    - tests/Feature/ApprehensionTest.php
    - tests/Feature/ApprehensionExportTest.php
    - tests/Feature/AccidentTest.php
    - tests/Feature/AccidentExportTest.php
  modified:
    - app/Models/Apprehension.php
    - app/Models/Accident.php
    - routes/web.php
    - resources/js/components/StatusBadge.vue
    - tests/Feature/PlaceholderPageTest.php

key-decisions:
  - "Reused Violation::VIOLATION_TYPES and Violation::VEHICLE_TYPES constants for apprehension dropdown options (shared taxonomy)"
  - "AccidentExport maps party_type->value for enum string output in Excel"
  - "Updated PlaceholderPageTest to use waste-disposals route (still placeholder) after replacing accidents/apprehensions routes"

patterns-established:
  - "Module backend pattern: controller+formrequest+policy+export+scope identical structure across violations, apprehensions, accidents"

requirements-completed: [APPR-01, APPR-02, APPR-03, APPR-04, APPR-05, APPR-06, APPR-07, APPR-08, ACCD-01, ACCD-02, ACCD-03, ACCD-04, ACCD-05, ACCD-06]

# Metrics
duration: 7min
completed: 2026-03-08
---

# Phase 7 Plan 1: Apprehensions & Accidents Backend Summary

**Two module backends with controllers, exports, policies, model scopes, and 33 feature tests replicating the Violations pattern**

## Performance

- **Duration:** 7 min
- **Started:** 2026-03-07T22:44:35Z
- **Completed:** 2026-03-07T22:51:52Z
- **Tasks:** 2
- **Files modified:** 21

## Accomplishments
- ApprehensionController and AccidentController serve paginated, filtered, sorted index endpoints with photo URLs appended via through()
- Update endpoints modify all fields except doc_number with photo add via Spatie MediaLibrary
- Export endpoints download XLSX with filter pass-through using FromQuery/WithHeadings/WithMapping
- StatusBadge now supports individual (blue), pedestrian (orange), passenger (purple) accident party type variants
- 33 new feature tests (16 apprehension + 17 accident) all passing; full suite 182 tests green

## Task Commits

Each task was committed atomically:

1. **Task 1: Apprehensions backend** - `48aa545` (feat)
2. **Task 2: Accidents backend** - `9352260` (feat)

## Files Created/Modified
- `app/Models/Apprehension.php` - Added scopeFiltered for date range, violation_type, barangay_id
- `app/Models/Accident.php` - Added scopeFiltered for date range, barangay_id, party_type
- `app/Http/Controllers/ApprehensionController.php` - Index/update/export with sorting, filtering, pagination
- `app/Http/Controllers/AccidentController.php` - Index/update/export with sorting, filtering, pagination
- `app/Http/Requests/Apprehension/UpdateApprehensionRequest.php` - Array-syntax validation for all apprehension fields
- `app/Http/Requests/Accident/UpdateAccidentRequest.php` - Array-syntax validation with AccidentPartyType enum
- `app/Policies/ApprehensionPolicy.php` - viewAny/update always true (ownership deferred)
- `app/Policies/AccidentPolicy.php` - viewAny/update always true (ownership deferred)
- `app/Exports/ApprehensionExport.php` - Excel export with filtered query and field mapping
- `app/Exports/AccidentExport.php` - Excel export with filtered query and enum value mapping
- `routes/web.php` - Replaced two Route::inertia placeholders with six controller routes
- `resources/js/types/apprehension.ts` - ApprehensionData and ApprehensionPageProps interfaces
- `resources/js/types/accident.ts` - AccidentData and AccidentPageProps interfaces
- `resources/js/components/StatusBadge.vue` - Added individual, pedestrian, passenger CVA variants and dot colors
- `resources/js/pages/modules/apprehensions/Index.vue` - Placeholder for Inertia component resolution
- `resources/js/pages/modules/accidents/Index.vue` - Placeholder for Inertia component resolution
- `tests/Feature/ApprehensionTest.php` - 13 tests: page display, auth, filters, sort, pagination, CRUD, photos
- `tests/Feature/ApprehensionExportTest.php` - 3 tests: export, filter pass-through, guest blocked
- `tests/Feature/AccidentTest.php` - 14 tests: page display, auth, filters, sort, pagination, CRUD, photos, enum validation
- `tests/Feature/AccidentExportTest.php` - 3 tests: export, filter pass-through, guest blocked
- `tests/Feature/PlaceholderPageTest.php` - Updated to use waste-disposals (still placeholder)

## Decisions Made
- Reused Violation::VIOLATION_TYPES and Violation::VEHICLE_TYPES constants for apprehension dropdown options (shared taxonomy across violations and apprehensions)
- AccidentExport maps party_type->value for clean enum string output in Excel
- Updated PlaceholderPageTest to use waste-disposals route after replacing accidents/apprehensions routes with controllers

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Updated PlaceholderPageTest after route replacement**
- **Found during:** Task 2 (Accidents backend)
- **Issue:** PlaceholderPageTest expected /accidents to render ComingSoon component, but route now uses AccidentController
- **Fix:** Changed test to use /waste-disposals route which is still a placeholder
- **Files modified:** tests/Feature/PlaceholderPageTest.php
- **Verification:** Full test suite passes (182 tests, 930 assertions)
- **Committed in:** 9352260 (Task 2 commit)

---

**Total deviations:** 1 auto-fixed (1 bug)
**Impact on plan:** Necessary fix to maintain test suite integrity after planned route changes. No scope creep.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Both module backends fully functional with index/update/export endpoints
- Placeholder Index.vue pages ready for Plan 07-02 frontend implementation
- TypeScript interfaces and StatusBadge variants ready for Vue component development

---
*Phase: 07-apprehensions-accidents*
*Completed: 2026-03-08*
