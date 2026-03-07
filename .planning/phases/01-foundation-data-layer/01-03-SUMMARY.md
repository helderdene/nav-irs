---
phase: 01-foundation-data-layer
plan: 03
subsystem: database
tags: [eloquent, spatie-activitylog, spatie-medialibrary, enums, factories, document-numbering, tdd]

# Dependency graph
requires:
  - phase: 01-foundation-data-layer/01-01
    provides: "All database tables (migrations) and Spatie packages"
provides:
  - "9 Eloquent models with relationships, casts, fillable, LogsActivity, and HasMedia"
  - "5 string-backed PHP enums for typed fields"
  - "DocumentNumberService with DB-level locking for MMDDYY-####[-suffix] format"
  - "8 factories with realistic Faker data"
  - "Unit tests for document number generation (8 tests)"
  - "Feature tests for audit log integration (5 tests)"
affects: [01-04, all-modules, dashboard, reports]

# Tech tracking
tech-stack:
  added: []
  patterns: [LogsActivity trait on all models, tapActivity for IP capture, casts() method pattern, HasMedia with singleFile collections, DB::transaction lockForUpdate for atomic counters]

key-files:
  created:
    - app/Services/DocumentNumberService.php
    - app/Models/DocumentNumberCounter.php
    - app/Models/Barangay.php
    - app/Models/Operator.php
    - app/Models/CctvRequest.php
    - app/Models/Violation.php
    - app/Models/Apprehension.php
    - app/Models/Accident.php
    - app/Models/WasteDisposal.php
    - app/Models/ElectricalIncident.php
    - app/Enums/Shift.php
    - app/Enums/CctvRequestResult.php
    - app/Enums/CctvRequestStatus.php
    - app/Enums/AccidentPartyType.php
    - app/Enums/ViolationOutcome.php
    - database/factories/BarangayFactory.php
    - database/factories/OperatorFactory.php
    - database/factories/CctvRequestFactory.php
    - database/factories/ViolationFactory.php
    - database/factories/ApprehensionFactory.php
    - database/factories/AccidentFactory.php
    - database/factories/WasteDisposalFactory.php
    - database/factories/ElectricalIncidentFactory.php
    - tests/Unit/DocumentNumberServiceTest.php
    - tests/Feature/AuditLogTest.php
  modified: []

key-decisions:
  - "Used DB::table() for DocumentNumberService counter queries (raw queries appropriate for atomic low-level operations)"
  - "Unit test with TestCase+RefreshDatabase binding since DocumentNumberService requires database access"
  - "Enums placed in app/Enums/ namespace (artisan make:enum defaults to app/, moved manually)"

patterns-established:
  - "Model pattern: HasFactory + LogsActivity traits, casts() method, getActivitylogOptions with logFillable/logOnlyDirty/dontSubmitEmptyLogs, tapActivity for IP"
  - "HasMedia pattern: implements HasMedia interface, InteractsWithMedia trait, registerMediaCollections with singleFile collections"
  - "Factory pattern: lazy FK resolution via Model::factory(), fake doc numbers via numerify('######-####')"
  - "DocumentNumberService: DB::transaction with lockForUpdate for atomic counter increments"

requirements-completed: [FOUN-10, FOUN-11]

# Metrics
duration: 5min
completed: 2026-03-07
---

# Phase 1 Plan 3: Eloquent Models & Document Numbering Summary

**9 models with LogsActivity/HasMedia, 5 enums, DocumentNumberService with DB-level locking, and 13 passing tests covering doc number format and audit trail**

## Performance

- **Duration:** 5 min
- **Started:** 2026-03-07T06:47:49Z
- **Completed:** 2026-03-07T06:53:43Z
- **Tasks:** 3
- **Files modified:** 25

## Accomplishments
- DocumentNumberService generates atomic MMDDYY-####[-suffix] document numbers with per-module per-date counters using DB-level row locking
- All 8 domain models (Barangay, Operator, CctvRequest, Violation, Apprehension, Accident, WasteDisposal, ElectricalIncident) with correct relationships, fillable, casts, LogsActivity, and HasMedia where needed
- 5 PHP string-backed enums (Shift, CctvRequestResult, CctvRequestStatus, AccidentPartyType, ViolationOutcome) matching migration enum columns
- 8 factories with realistic Faker data and lazy FK resolution
- 13 tests passing: 8 unit tests for document number generation (TDD), 5 feature tests for audit logging

## Task Commits

Each task was committed atomically:

1. **Task 1: Create DocumentNumberService with tests (TDD RED)** - `f82ee34` (test)
2. **Task 1: Create DocumentNumberService with tests (TDD GREEN)** - `8b53084` (feat)
3. **Task 2: Create all Eloquent models with enums, relationships, and factories** - `ee10568` (feat)
4. **Task 3: Write audit log integration test** - `c434754` (test)

_Note: Task 1 followed TDD with separate RED and GREEN commits_

## Files Created/Modified
- `app/Services/DocumentNumberService.php` - Atomic doc number generation with DB locking
- `app/Models/DocumentNumberCounter.php` - Counter model for document numbering
- `app/Models/Barangay.php` - Reference data model with 6 HasMany relationships
- `app/Models/Operator.php` - CCTV operator with HasOne(User), HasMany relationships
- `app/Models/CctvRequest.php` - Footage request with approval workflow relationships
- `app/Models/Violation.php` - Traffic violation with HasMedia (photo_before, photo_after, ovr_photo)
- `app/Models/Apprehension.php` - Formal apprehension with HasMedia (apprehension_photo, ovr_photo)
- `app/Models/Accident.php` - Vehicular accident with HasMedia (photo, ovr_photo)
- `app/Models/WasteDisposal.php` - Waste disposal with HasMedia (photo_before, photo_after)
- `app/Models/ElectricalIncident.php` - Electrical incident with HasMedia (photo)
- `app/Enums/Shift.php` - Morning/Afternoon/Night operator shifts
- `app/Enums/CctvRequestResult.php` - Positive/Negative/Pending CCTV results
- `app/Enums/CctvRequestStatus.php` - Open/ForApproval/Approved/Closed workflow states
- `app/Enums/AccidentPartyType.php` - Individual/Pedestrian/Passenger party types
- `app/Enums/ViolationOutcome.php` - Resolved/Unresolved/Pending outcomes
- `database/factories/BarangayFactory.php` - Barangay test data
- `database/factories/OperatorFactory.php` - Operator test data with Shift enum
- `database/factories/CctvRequestFactory.php` - CCTV request test data with enum fields
- `database/factories/ViolationFactory.php` - Violation test data
- `database/factories/ApprehensionFactory.php` - Apprehension test data
- `database/factories/AccidentFactory.php` - Accident test data with AccidentPartyType
- `database/factories/WasteDisposalFactory.php` - Waste disposal test data
- `database/factories/ElectricalIncidentFactory.php` - Electrical incident test data
- `tests/Unit/DocumentNumberServiceTest.php` - 8 tests for doc number format, sequencing, suffixes, padding
- `tests/Feature/AuditLogTest.php` - 5 tests for create/update/delete audit logging, IP capture, empty change filtering

## Decisions Made
- Used `DB::table()` for DocumentNumberService counter operations rather than Eloquent -- appropriate for low-level atomic operations where raw queries with lockForUpdate are needed
- Placed Unit test with `uses(Tests\TestCase::class, RefreshDatabase::class)` since DocumentNumberService requires database access via DB facade
- Created enums in `app/Enums/` namespace manually since `make:enum` places files at `app/` root

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Unit test required TestCase binding for DB facade**
- **Found during:** Task 1 (DocumentNumberService TDD GREEN phase)
- **Issue:** Unit tests in Pest don't have TestCase binding by default; DB facade threw "A facade root has not been set"
- **Fix:** Added `uses(Tests\TestCase::class, RefreshDatabase::class)` to bind the test to Laravel's TestCase
- **Files modified:** tests/Unit/DocumentNumberServiceTest.php
- **Verification:** All 8 tests pass
- **Committed in:** 8b53084

**2. [Rule 3 - Blocking] Enums created in wrong directory by artisan**
- **Found during:** Task 2 (enum creation)
- **Issue:** `php artisan make:enum` placed files at `app/` root instead of `app/Enums/`
- **Fix:** Created `app/Enums/` directory, removed misplaced files, wrote enums with correct namespace
- **Files modified:** app/Enums/*.php (5 files)
- **Verification:** All 5 enums resolve correctly
- **Committed in:** ee10568

---

**Total deviations:** 2 auto-fixed (2 blocking)
**Impact on plan:** Both fixes were necessary for correct execution. No scope creep.

## Issues Encountered
None beyond the auto-fixed deviations above.

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- All models, enums, factories, and services are ready for Plan 01-04 (seeders)
- All models are ready for module controllers/views in Phases 4-7
- DocumentNumberService is available for doc_number generation in all module create operations
- Audit logging is active on all models -- no additional setup needed

## Self-Check: PASSED

- All 25 created files verified present
- All 4 commits (f82ee34, 8b53084, ee10568, c434754) verified in git log

---
*Phase: 01-foundation-data-layer*
*Completed: 2026-03-07*
