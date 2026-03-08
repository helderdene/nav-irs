---
phase: 05-unified-incident-entry-form
plan: 01
subsystem: api
tags: [laravel, eloquent, inertia, gate-authorization, form-request, service-layer, polymorphic-routing]

# Dependency graph
requires:
  - phase: 01-foundation-and-data-layer
    provides: DocumentNumberService, all 6 module models, Spatie MediaLibrary + Permission
  - phase: 04-cctv-footage-requests
    provides: CctvRequestController patterns, Gate::authorize() usage
provides:
  - IncidentController with create() and store() endpoints
  - IncidentService with type-routing, mapPayload, handlePhotos, preGenerateDocNumbers
  - StoreIncidentRequest with polymorphic validation
  - Gate create-incident authorization (enforcer restricted to 3 types)
  - Migration adding time, notes, vehicle_type columns to 6 module tables
  - CctvRequest HasMedia integration with scene_photo collection
  - Routes GET /incidents/create and POST /incidents
  - Placeholder Create.vue Inertia page
affects: [05-02, 05-03, 06, 07, 08]

# Tech tracking
tech-stack:
  added: []
  patterns: [service-layer-type-routing, polymorphic-form-request, gate-per-type-authorization]

key-files:
  created:
    - app/Http/Controllers/IncidentController.php
    - app/Services/IncidentService.php
    - app/Http/Requests/Incident/StoreIncidentRequest.php
    - database/migrations/2026_03_08_000001_add_unified_form_columns.php
    - resources/js/pages/incidents/Create.vue
    - tests/Feature/IncidentTest.php
  modified:
    - app/Models/CctvRequest.php
    - app/Models/Violation.php
    - app/Models/Accident.php
    - app/Models/Apprehension.php
    - app/Models/WasteDisposal.php
    - app/Models/ElectricalIncident.php
    - app/Providers/AppServiceProvider.php
    - routes/web.php

key-decisions:
  - "Defaulted requesting_party to empty string for CCTV type since DB column is NOT NULL but field is optional in unified form"
  - "Kept photo validation as nullable in StoreIncidentRequest (waste type photo_before/photo_after required enforcement deferred to frontend wizard Step 4)"
  - "Used Gate::define in AppServiceProvider rather than a separate Policy class since create-incident checks a string type parameter, not a model instance"
  - "Mapped form notes field to CctvRequest remarks column per existing schema; added notes column to other 5 tables"

patterns-established:
  - "IncidentService typeMap pattern: array mapping incident_type string to model class, module key, suffix, and redirect route"
  - "mapPayload pattern: match() on type to build model-specific arrays with field renaming (e.g., ctpmo_name -> enforcer_name)"
  - "Gate-based per-type authorization: create-incident gate checks user role + incident type for fine-grained access control"

requirements-completed: [UNIF-02, UNIF-04, UNIF-05, UNIF-07, UNIF-08, UNIF-09, UNIF-10]

# Metrics
duration: 6min
completed: 2026-03-08
---

# Phase 5 Plan 01: Unified Incident Backend Summary

**IncidentController + IncidentService with type-routing to 7 module tables, Gate authorization, polymorphic FormRequest validation, and 13 feature tests**

## Performance

- **Duration:** 6 min
- **Started:** 2026-03-07T20:17:41Z
- **Completed:** 2026-03-07T20:24:04Z
- **Tasks:** 1 (TDD: RED + GREEN)
- **Files modified:** 14

## Accomplishments
- POST /incidents creates records in all 7 module tables with correct field mapping (date column names, notes/remarks, ctpmo_name/enforcer_name, vehicles/vehicles_involved, cleanup_datetime/cleanup_at)
- Role-based type filtering: enforcers restricted to vio-ovr, vio-no-ovr, apprehension; admin/operator get all 7 types
- Doc numbers pre-generated via existing DocumentNumberService with correct module key and suffix per type
- Redirects to correct module index route with highlight flash and success message
- All 13 feature tests green covering all 7 types, role enforcement, validation, create page props, and redirect behavior
- Full test suite (126 tests) green with zero regressions

## Task Commits

Each task was committed atomically (TDD flow):

1. **Task 1 RED: Failing tests** - `a2eb93c` (test)
2. **Task 1 GREEN: Implementation** - `98c8145` (feat)

## Files Created/Modified
- `database/migrations/2026_03_08_000001_add_unified_form_columns.php` - Adds time, notes, vehicle_type columns to 6 module tables
- `app/Http/Controllers/IncidentController.php` - create() and store() endpoints for unified form
- `app/Services/IncidentService.php` - Type routing with mapPayload, handlePhotos, preGenerateDocNumbers, redirectRoute
- `app/Http/Requests/Incident/StoreIncidentRequest.php` - Shared + type-conditional validation rules with Gate authorization
- `app/Providers/AppServiceProvider.php` - Gate::define('create-incident') for role-based type access
- `app/Models/CctvRequest.php` - Added HasMedia, InteractsWithMedia, scene_photo collection, time to fillable
- `app/Models/Violation.php` - Added time, notes to fillable
- `app/Models/Accident.php` - Added time, notes to fillable
- `app/Models/Apprehension.php` - Added time, notes, vehicle_type to fillable
- `app/Models/WasteDisposal.php` - Added time, notes to fillable
- `app/Models/ElectricalIncident.php` - Added time, notes to fillable
- `routes/web.php` - Added GET /incidents/create and POST /incidents routes
- `resources/js/pages/incidents/Create.vue` - Placeholder Inertia page (full wizard in Plan 05-02)
- `tests/Feature/IncidentTest.php` - 13 feature tests for all types, roles, validation, redirects

## Decisions Made
- Defaulted `requesting_party` to empty string for CCTV type since the DB column is NOT NULL but the field is optional in the unified form context
- Kept photo validation as nullable in StoreIncidentRequest; waste type photo requirements will be enforced in the frontend wizard (Plan 05-02)
- Used Gate::define in AppServiceProvider rather than a separate IncidentPolicy, since the authorization checks a string type parameter rather than a model instance
- Mapped form `notes` field to CctvRequest `remarks` column per existing schema; added `notes` column to other 5 module tables via migration

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed requesting_party NOT NULL constraint for CCTV type**
- **Found during:** Task 1 GREEN (implementation)
- **Issue:** `cctv_requests.requesting_party` is NOT NULL in the schema but the unified form treats it as optional
- **Fix:** Default to empty string in mapPayload for request type
- **Files modified:** app/Services/IncidentService.php
- **Verification:** POST /incidents with type=request succeeds without providing requesting_party
- **Committed in:** 98c8145 (Task 1 GREEN commit)

**2. [Rule 1 - Bug] Fixed barangay_id NOT NULL constraint in tests**
- **Found during:** Task 1 GREEN (test verification)
- **Issue:** barangay_id is a required foreign key (NOT NULL) on all module tables, but two tests omitted it
- **Fix:** Added barangay_id to enforcer vio-ovr test and redirect flash test
- **Verification:** All 13 tests pass
- **Committed in:** 98c8145 (Task 1 GREEN commit)

---

**Total deviations:** 2 auto-fixed (2 bugs)
**Impact on plan:** Both auto-fixes necessary for database constraint compliance. No scope creep.

## Issues Encountered
- Vite manifest error on GET /incidents/create test required running `npm run build` to include the new Create.vue page in the manifest

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Backend fully functional for Plan 05-02 (frontend wizard Vue components)
- All 7 types route correctly to their module tables with proper field mapping
- Pre-generated doc numbers available as Inertia props
- Placeholder Create.vue ready to be replaced with full wizard implementation
- Gate authorization and FormRequest validation are in place for the frontend to submit to

---
*Phase: 05-unified-incident-entry-form*
*Completed: 2026-03-08*
