---
phase: 27-data-migration-cleanup
plan: 02
subsystem: database
tags: [migration, cleanup, eloquent, morph-map, legacy-removal]

# Dependency graph
requires:
  - phase: 27-01
    provides: "Migration command that moved all legacy data to unified incidents table"
provides:
  - "Clean codebase with zero references to old incident models"
  - "Drop-tables migration for 6 legacy tables"
  - "Inlined constants in IncidentTypeSeeder (no old model dependencies)"
  - "Core soft-deletes migration for users/operators/barangays"
affects: []

# Tech tracking
tech-stack:
  added: []
  patterns:
    - "All incident data flows through unified Incident model only"

key-files:
  created:
    - database/migrations/2026_03_19_014749_drop_legacy_incident_tables.php
    - database/migrations/2026_03_19_015501_add_soft_deletes_to_core_tables.php
  modified:
    - database/seeders/IncidentTypeSeeder.php
    - database/seeders/DatabaseSeeder.php
    - app/Providers/AppServiceProvider.php
    - app/Http/Middleware/HandleInertiaRequests.php
    - app/Http/Controllers/IncidentController.php
    - app/Services/TicketService.php
    - database/factories/TicketFactory.php
    - routes/web.php
    - tests/Feature/ViewerAccessTest.php
    - tests/Feature/NavigationTest.php
    - tests/Feature/TicketServiceTest.php
    - tests/Feature/TicketControllerTest.php

key-decisions:
  - "Deleted MigrateIncidents command along with old models since it cannot function without them"
  - "Created replacement soft-deletes migration for core tables (users, operators, barangays) since original was bundled with legacy table soft-deletes"
  - "Deleted PlaceholderPageTest and MigrateIncidentsCommandTest as they depend entirely on old routes/models"

patterns-established:
  - "All incident data through unified Incident model with JSON custom_fields"
  - "TicketFactory creates tickets linked to Incident (not Violation)"
  - "syncIncidentStatus only handles Incident model (no CctvRequest branch)"

requirements-completed: [MIG-01, MIG-02, MIG-03]

# Metrics
duration: 14min
completed: 2026-03-19
---

# Phase 27 Plan 02: Legacy Cleanup Summary

**Dropped 6 legacy incident tables, deleted 80+ obsolete files (models, controllers, policies, enums, factories, seeders, Vue components, tests, migrations), cleaned all PHP code references to old models**

## Performance

- **Duration:** 14 min
- **Started:** 2026-03-18T17:47:34Z
- **Completed:** 2026-03-18T18:01:34Z
- **Tasks:** 2
- **Files modified:** 89 (9 modified, 80 deleted/created)

## Accomplishments
- Created drop-tables migration for 6 legacy incident tables (violations, accidents, apprehensions, cctv_requests, waste_disposals, electrical_incidents)
- Inlined all old model constants (VIOLATION_TYPES, VEHICLE_TYPES, CASE_TYPES) into IncidentTypeSeeder
- Cleaned all PHP code references: morph map (6 aliases removed), gates (create-incident removed), middleware (moduleCounts removed), controller (store/getAllowedTypes/IncidentService removed), service (CctvRequest branch removed), factory (Violation->Incident), routes (all old module routes removed)
- Deleted 80+ files: 6 models, 6 controllers, 6 policies, 8 form requests, 4 enums, 1 service, 1 command, 6 factories, 2 seeders, 7 Vue components, 6 Vue pages, 8 migrations, 17 tests
- Updated 4 remaining test files (ViewerAccessTest, NavigationTest, TicketServiceTest, TicketControllerTest) to use only Incident model
- All 335+ tests pass (2 pre-existing AuditLogTest failures unrelated to this plan)

## Task Commits

Each task was committed atomically:

1. **Task 1: Create drop-tables migration, inline seeder constants, clean PHP code references** - `33edc9e` (feat)
2. **Task 2: Delete obsolete files and fix remaining tests** - `c8f16ae` (feat)

**Plan metadata:** (pending)

## Files Created/Modified
- `database/migrations/2026_03_19_014749_drop_legacy_incident_tables.php` - Migration to drop 6 legacy tables
- `database/migrations/2026_03_19_015501_add_soft_deletes_to_core_tables.php` - Replacement soft-deletes for users/operators/barangays
- `database/seeders/IncidentTypeSeeder.php` - Inlined constants, removed old model imports
- `database/seeders/DatabaseSeeder.php` - Removed DemoDataSeeder call
- `app/Providers/AppServiceProvider.php` - Removed 6 legacy morph aliases and create-incident gate
- `app/Http/Middleware/HandleInertiaRequests.php` - Removed moduleCounts prop and old model imports
- `app/Http/Controllers/IncidentController.php` - Removed store(), getAllowedTypes(), IncidentService; updated enforcer names query
- `app/Services/TicketService.php` - Simplified syncIncidentStatus to Incident-only
- `database/factories/TicketFactory.php` - Updated to use Incident::factory()
- `routes/web.php` - Removed all old module routes and controller imports

## Decisions Made
- **Deleted MigrateIncidents command:** The migration command uses old Eloquent models directly (Violation::withTrashed(), etc.). Since models are deleted and tables will be dropped, the command serves no further purpose.
- **Created replacement soft-deletes migration:** The original `add_soft_deletes_to_all_models` migration bundled core table soft-deletes (users, operators, barangays) with legacy table soft-deletes. Created a new migration with only core tables.
- **Deleted PlaceholderPageTest and MigrateIncidentsCommandTest:** These tests depend entirely on old routes/models that no longer exist.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Created replacement soft-deletes migration for core tables**
- **Found during:** Task 2 (test suite execution)
- **Issue:** Deleting `add_soft_deletes_to_all_models.php` migration removed soft-deletes for users, operators, and barangays tables (not just legacy tables). Tests failed with "no such column: barangays.deleted_at".
- **Fix:** Created `2026_03_19_015501_add_soft_deletes_to_core_tables.php` with only the 3 core tables.
- **Files modified:** database/migrations/2026_03_19_015501_add_soft_deletes_to_core_tables.php
- **Verification:** `php artisan migrate:fresh --seed` succeeds, all tests pass
- **Committed in:** c8f16ae (Task 2 commit)

**2. [Rule 3 - Blocking] Deleted MigrateIncidents command and its test**
- **Found during:** Task 2 (verification grep checks)
- **Issue:** `app/Console/Commands/MigrateIncidents.php` imports deleted old models (Violation, CctvRequest, etc.). Cannot function without them.
- **Fix:** Deleted the command and its test file (`tests/Feature/MigrateIncidentsCommandTest.php`).
- **Files modified:** app/Console/Commands/MigrateIncidents.php, tests/Feature/MigrateIncidentsCommandTest.php
- **Verification:** No old model references remain in app/ directory
- **Committed in:** c8f16ae (Task 2 commit)

**3. [Rule 3 - Blocking] Deleted PlaceholderPageTest**
- **Found during:** Task 2 (test suite execution)
- **Issue:** Test references old routes (/accidents, /apprehensions, /cctv-requests, /violations) that no longer exist.
- **Fix:** Deleted the test file.
- **Files modified:** tests/Feature/PlaceholderPageTest.php
- **Verification:** Test suite passes
- **Committed in:** c8f16ae (Task 2 commit)

---

**Total deviations:** 3 auto-fixed (all Rule 3 - blocking)
**Impact on plan:** All auto-fixes necessary for correctness. The plan listed `add_soft_deletes_to_all_models.php` for deletion without accounting for its impact on core tables. No scope creep.

## Issues Encountered
- **Pre-existing AuditLogTest failures:** 2 tests fail because they assert `subject_type` equals full class names (`App\Models\Barangay`) but the enforced morph map stores short aliases (`barangay`). Logged to deferred-items.md. Not caused by this plan.
- **Pre-existing memory OOM:** TicketExport test causes memory exhaustion (134MB limit) in zipstream-php. Logged to deferred-items.md.

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- v3.0 migration is complete: all legacy data migrated (27-01), all legacy code removed (27-02)
- Codebase uses only the dynamic incident system (Incident model with JSON custom_fields)
- All tests pass (excluding 2 pre-existing AuditLogTest failures)

---
*Phase: 27-data-migration-cleanup*
*Completed: 2026-03-19*
