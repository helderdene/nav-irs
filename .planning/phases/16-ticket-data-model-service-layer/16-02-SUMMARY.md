---
phase: 16-ticket-data-model-service-layer
plan: 02
subsystem: services
tags: [service-layer, tdd, tracking-number, state-machine, audit-trail, validation]

# Dependency graph
requires:
  - phase: 16-ticket-data-model-service-layer
    plan: 01
    provides: Ticket model, TicketStatusHistory model, TicketStatus enum, factories
provides:
  - TrackingNumberService for NVT-XXXXXX tracking number generation with retry loop
  - TicketService for ticket creation, state machine transitions, and department assignment
  - Feature tests proving all service behaviors
affects: [16-03, 17-ticket-ui, 18-enforcer-dashboard, 19-public-tracking]

# Tech tracking
tech-stack:
  added: []
  patterns: [service-layer-with-constructor-injection, tdd-red-green, db-transaction-wrapping, enum-state-machine-enforcement, denormalized-timestamps]

key-files:
  created:
    - app/Services/TrackingNumberService.php
    - app/Services/TicketService.php
    - tests/Feature/TrackingNumberServiceTest.php
    - tests/Feature/TicketServiceTest.php
  modified:
    - app/Models/TicketStatusHistory.php

key-decisions:
  - "Added boot event on TicketStatusHistory to auto-set created_at since model uses $timestamps=false but migration has NOT NULL created_at column"

patterns-established:
  - "Service constructor injection: TicketService depends on TrackingNumberService via constructor"
  - "State machine enforcement: Service validates transitions via enum canTransitionTo() before DB update"
  - "Denormalized timestamps: assigned_at, resolved_at, closed_at set during transition for query performance"
  - "Dual audit trail: TicketStatusHistory for domain-level history + Spatie activitylog for system-level audit"

requirements-completed: [TKTC-02, TKTC-03, TKTC-04]

# Metrics
duration: 4min
completed: 2026-03-16
---

# Phase 16 Plan 02: Ticket Services Summary

**TrackingNumberService generates NVT-XXXXXX codes with unambiguous charset; TicketService enforces forward-only state machine with denormalized timestamps, history records, and activity logging -- 20 TDD tests green**

## Performance

- **Duration:** 4 min
- **Started:** 2026-03-15T20:16:46Z
- **Completed:** 2026-03-15T20:20:46Z
- **Tasks:** 2
- **Files modified:** 5

## Accomplishments
- Built TrackingNumberService with NVT-XXXXXX format, 32-char unambiguous charset (excludes I, O, 0, 1), retry loop up to 5 attempts
- Built TicketService with create/transition/assignDepartment methods wrapping DB transactions
- State machine enforcement via TicketStatus enum canTransitionTo() with ValidationException on invalid transitions
- Denormalized timestamp setting (assigned_at, resolved_at, closed_at) during transitions for query performance
- Required resolution notes validation when transitioning to Resolved
- Auto-transition from Open to Assigned when department is assigned
- 20 feature tests (4 TrackingNumberService + 16 TicketService) all passing

## Task Commits

Each task was committed atomically:

1. **Task 1: Create TrackingNumberService with tests** - `86cbdad` (feat)
2. **Task 2: Create TicketService with tests** - `792bdee` (feat)

## Files Created/Modified
- `app/Services/TrackingNumberService.php` - NVT-XXXXXX tracking number generation with retry loop and unambiguous charset
- `app/Services/TicketService.php` - Core ticket business logic: create, transition, assignDepartment with state machine enforcement
- `tests/Feature/TrackingNumberServiceTest.php` - 4 tests: format, uniqueness, charset exclusion, no-throw on success
- `tests/Feature/TicketServiceTest.php` - 16 tests: create, transition valid/invalid, denormalized timestamps, history, activity log, assignDepartment
- `app/Models/TicketStatusHistory.php` - Added boot event to auto-set created_at

## Decisions Made
- Added `booted()` static method on TicketStatusHistory to auto-set `created_at` via creating event, since the model uses `$timestamps = false` but the migration defines `created_at` as NOT NULL. This keeps the write-once-timestamp pattern clean without requiring callers to manually set the timestamp.

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] TicketStatusHistory created_at NOT NULL constraint**
- **Found during:** Task 2 (TicketService implementation)
- **Issue:** TicketStatusHistory model has `$timestamps = false` but migration defines `created_at` as NOT NULL. Creating records without explicitly setting `created_at` caused SQL constraint violations.
- **Fix:** Added `booted()` method with `static::creating()` event to auto-set `created_at ??= now()` on the TicketStatusHistory model
- **Files modified:** app/Models/TicketStatusHistory.php
- **Verification:** All 20 tests pass, including status history creation tests
- **Committed in:** 792bdee (Task 2 commit)

---

**Total deviations:** 1 auto-fixed (1 blocking)
**Impact on plan:** Essential fix for model correctness. The Plan 01 model had timestamps disabled but a NOT NULL created_at column, requiring the boot event to bridge the gap. No scope creep.

## Issues Encountered
- Pre-existing AuditLogTest failures (2 tests) caused by 16-01's morph map enforcement changing subject_type/causer_type from FQCN to morph aliases -- out of scope, not caused by this plan
- Pre-existing Pint formatting issues in 5 test files -- noted in 16-01-SUMMARY.md, out of scope
- Pre-existing memory exhaustion in export-related tests -- unrelated zipstream issue, out of scope

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Service layer complete with TrackingNumberService and TicketService
- Controllers can delegate all ticket operations to TicketService
- Ready for Plan 16-03 (integration/validation tests)
- Ready for Phase 17 (Ticket UI) which will use these services

## Self-Check: PASSED

All 5 files verified present. Both task commits (86cbdad, 792bdee) verified in git log.

---
*Phase: 16-ticket-data-model-service-layer*
*Completed: 2026-03-16*
