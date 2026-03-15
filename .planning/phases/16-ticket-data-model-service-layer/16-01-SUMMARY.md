---
phase: 16-ticket-data-model-service-layer
plan: 01
subsystem: database
tags: [eloquent, migrations, enums, morph-map, factories, tickets, sms]

# Dependency graph
requires:
  - phase: 15-department-admin-crud
    provides: Department model and factory
provides:
  - Ticket model with polymorphic morph (ticketable) and relationships
  - TicketStatusHistory model for audit trail
  - SmsLog model for SMS send tracking
  - TicketStatus enum with state machine transitions
  - TicketSourceType enum
  - Enforced morph map for all application models
  - TicketFactory with 6 states (assigned, inProgress, resolved, closed, withDepartment, withReporter)
affects: [16-02, 16-03, 17-ticket-ui, 18-enforcer-dashboard, 19-public-tracking, 20-sms-integration]

# Tech tracking
tech-stack:
  added: []
  patterns: [polymorphic-morph-ticketable, enforced-morph-map, enum-state-machine-transitions]

key-files:
  created:
    - app/Enums/TicketStatus.php
    - app/Enums/TicketSourceType.php
    - app/Models/Ticket.php
    - app/Models/TicketStatusHistory.php
    - app/Models/SmsLog.php
    - database/migrations/2026_03_16_000001_create_tickets_table.php
    - database/migrations/2026_03_16_000002_create_ticket_status_history_table.php
    - database/migrations/2026_03_16_000003_create_sms_logs_table.php
    - database/factories/TicketFactory.php
    - database/factories/TicketStatusHistoryFactory.php
    - database/factories/SmsLogFactory.php
  modified:
    - app/Providers/AppServiceProvider.php

key-decisions:
  - "Expanded enforceMorphMap to all 13 models (not just 6 incident models) to support Spatie activity log morph columns"

patterns-established:
  - "Enum state machine: TicketStatus::transitionsTo() returns valid next states, canTransitionTo() validates"
  - "Morph map: All models using LogsActivity must be in enforceMorphMap"

requirements-completed: [TKTC-02, TKTC-03, TKTC-04, NOTF-02]

# Metrics
duration: 4min
completed: 2026-03-16
---

# Phase 16 Plan 01: Ticket Data Model Summary

**Ticket schema with polymorphic morph, TicketStatus state machine enum, enforced morph map for all models, and factories with 6 Ticket states**

## Performance

- **Duration:** 4 min
- **Started:** 2026-03-15T20:09:28Z
- **Completed:** 2026-03-15T20:13:37Z
- **Tasks:** 2
- **Files modified:** 12

## Accomplishments
- Created 3 migrations (tickets, ticket_status_history, sms_logs) all applied successfully
- Built TicketStatus enum with state machine transition logic (Open->Assigned->InProgress->Resolved->Closed)
- Created Ticket, TicketStatusHistory, and SmsLog models with proper relationships, casts, and LogsActivity
- Built TicketFactory with 6 factory states for comprehensive test support
- Enforced morph map covering all 13 application models

## Task Commits

Each task was committed atomically:

1. **Task 1: Create enums, migrations, and morph map registration** - `68fc334` (feat)
2. **Task 2: Create Ticket, TicketStatusHistory, and SmsLog models with factories** - `716d135` (feat)

## Files Created/Modified
- `app/Enums/TicketStatus.php` - Status enum with transitionsTo() state machine
- `app/Enums/TicketSourceType.php` - Source type enum (Cctv, Public, Responder, Barangay)
- `app/Models/Ticket.php` - Ticket model with polymorphic morph, department FK, casts, LogsActivity
- `app/Models/TicketStatusHistory.php` - Status history audit trail model
- `app/Models/SmsLog.php` - SMS send log model
- `database/migrations/2026_03_16_000001_create_tickets_table.php` - Tickets table with morph columns and indexes
- `database/migrations/2026_03_16_000002_create_ticket_status_history_table.php` - Status history table
- `database/migrations/2026_03_16_000003_create_sms_logs_table.php` - SMS logs table
- `database/factories/TicketFactory.php` - Factory with assigned, inProgress, resolved, closed, withDepartment, withReporter states
- `database/factories/TicketStatusHistoryFactory.php` - Status history factory
- `database/factories/SmsLogFactory.php` - SMS log factory
- `app/Providers/AppServiceProvider.php` - Added configureMorphMap() with all 13 models

## Decisions Made
- Expanded enforceMorphMap to include all 13 models (User, Barangay, Operator, Department, Ticket, TicketStatusHistory, SmsLog, plus the 6 incident models) because Spatie activity log uses morph columns for subject_type and causer_type -- enforcing only incident models would break activity logging for all other models

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Expanded enforceMorphMap to all models**
- **Found during:** Task 2 (Model creation and factory verification)
- **Issue:** `Relation::enforceMorphMap()` with only 6 incident models caused `ClassMorphViolationException` for User and Barangay models because Spatie activity log stores subject_type/causer_type as morph columns
- **Fix:** Added all 13 models to the morph map (User, Barangay, Operator, Department, Ticket, TicketStatusHistory, SmsLog, plus original 6 incident models)
- **Files modified:** app/Providers/AppServiceProvider.php
- **Verification:** `Ticket::factory()->create()` succeeds, all factories work
- **Committed in:** 716d135 (Task 2 commit)

---

**Total deviations:** 1 auto-fixed (1 blocking)
**Impact on plan:** Essential fix for correctness -- enforceMorphMap requires all morph-target models, not just ticketable ones. No scope creep.

## Issues Encountered
- Pre-existing Pint formatting issues in test files (ExampleTest, TwoFactorAuthenticationTest, PasswordUpdateTest, PasswordConfirmationTest, PasswordResetTest) -- not caused by this plan's changes, out of scope

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Ticket data layer complete with all models, enums, factories, and morph map
- Ready for Plan 16-02 (TicketService and SmsService) which depends on these models
- Ready for Plan 16-03 (feature tests) which depends on factories

## Self-Check: PASSED

All 12 files verified present. Both task commits (68fc334, 716d135) verified in git log.

---
*Phase: 16-ticket-data-model-service-layer*
*Completed: 2026-03-16*
