---
phase: 17-incident-form-extension
plan: 01
subsystem: api
tags: [laravel, inertia, ticket, validation, enum, service-layer]

# Dependency graph
requires:
  - phase: 16-ticket-data-model-service-layer
    provides: TicketService, Ticket model, TicketSourceType enum, TrackingNumberService
provides:
  - Conditional ticket creation integrated into incident submission flow
  - TicketSourceType label() method for dropdown display
  - Reporter field validation rules (source_type, reporter_name, reporter_phone)
  - sourceTypeOptions Inertia prop on incidents/Create page
  - Flash message with tracking number when ticket is created
affects: [17-02-PLAN (frontend reporter fields), 18-ticket-management]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - "IncidentService returns array [$record, $ticket] for multi-model creation"
    - "required_with validation for conditional field groups (source_type required when reporter fields filled)"
    - "Enum label() method for human-readable dropdown options"

key-files:
  created: []
  modified:
    - app/Enums/TicketSourceType.php
    - app/Http/Requests/Incident/StoreIncidentRequest.php
    - app/Services/IncidentService.php
    - app/Http/Controllers/IncidentController.php
    - tests/Feature/IncidentTest.php

key-decisions:
  - "TicketSourceType morph type is cctv_request (underscore) matching enforceMorphMap, not cctv-request (hyphen)"
  - "IncidentService::store() returns array instead of Model to support optional ticket in single transaction"

patterns-established:
  - "Conditional ticket creation: only when source_type is present in form data"
  - "Flash message composition: base message + optional ticket tracking number suffix"

requirements-completed: [TKTC-01]

# Metrics
duration: 4min
completed: 2026-03-16
---

# Phase 17 Plan 01: Backend Reporter Fields & Ticket Integration Summary

**Conditional ticket creation via TicketService when source_type is provided during incident submission, with reporter field validation and tracking number flash messages**

## Performance

- **Duration:** 4 min
- **Started:** 2026-03-16T09:42:10Z
- **Completed:** 2026-03-16T09:46:33Z
- **Tasks:** 2
- **Files modified:** 5

## Accomplishments
- TicketSourceType enum extended with label() method returning human-readable labels for 4 source types
- Reporter field validation rules added with required_with logic ensuring source_type is required when reporter_name or reporter_phone is filled
- IncidentService conditionally creates tickets via TicketService when source_type is present, within the same DB transaction
- IncidentController passes sourceTypeOptions prop (4 options) and includes tracking number (NVT-XXXXXX) in flash message when ticket is created
- 7 new feature tests covering ticket creation, flash messages, validation, and GET props (32 total incident tests pass)

## Task Commits

Each task was committed atomically:

1. **Task 1: Backend -- TicketSourceType label, validation rules, IncidentService integration, controller update**
   - `669ca99` (test) - TDD RED: add failing tests for ticket creation via incident form
   - `aefa6af` (feat) - TDD GREEN: integrate ticket creation into incident submission flow

2. **Task 2: Feature tests for ticket creation, flash messages, validation, and GET props** - Tests already written and passing from Task 1 TDD cycle (no additional commit needed)

## Files Created/Modified
- `app/Enums/TicketSourceType.php` - Added label() method with match expression for 4 source types
- `app/Http/Requests/Incident/StoreIncidentRequest.php` - Added source_type, reporter_name, reporter_phone validation rules
- `app/Services/IncidentService.php` - Injected TicketService, changed store() return to array, conditional ticket creation
- `app/Http/Controllers/IncidentController.php` - Added sourceTypeOptions prop, destructured store() return, conditional flash message
- `tests/Feature/IncidentTest.php` - Added 7 new test cases for ticket integration

## Decisions Made
- TicketSourceType morph type uses `cctv_request` (underscore) matching the enforceMorphMap defined in AppServiceProvider, not `cctv-request` (hyphen) as initially assumed in test
- IncidentService::store() returns `array{0: Model, 1: Ticket|null}` instead of `Model` to support optional ticket creation within a single DB transaction
- Task 2 tests were written during Task 1's TDD RED phase since the plan specified identical test behaviors for both tasks

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed morph type expectation in test**
- **Found during:** Task 1 (TDD GREEN phase)
- **Issue:** Test expected `ticketable_type` to be `'cctv-request'` (hyphen) but the enforceMorphMap uses `'cctv_request'` (underscore)
- **Fix:** Changed test expectation from `'cctv-request'` to `'cctv_request'`
- **Files modified:** tests/Feature/IncidentTest.php
- **Verification:** Test passes with correct morph alias
- **Committed in:** aefa6af (Task 1 GREEN commit)

---

**Total deviations:** 1 auto-fixed (1 bug)
**Impact on plan:** Minor test expectation correction. No scope creep.

## Issues Encountered

Pre-existing test failures found in AuditLogTest (2 tests expect FQCN class names like `App\Models\User` but get morph aliases like `'user'` due to Phase 16 morph map expansion). These are NOT caused by this plan's changes and are out of scope.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness
- Backend integration complete, ready for Plan 02 (frontend reporter fields in Vue components)
- sourceTypeOptions prop is now available for the incident create form
- Flash message pattern established for ticket tracking number display

## Self-Check: PASSED

All 5 modified files exist. Both commit hashes (669ca99, aefa6af) verified in git log.

---
*Phase: 17-incident-form-extension*
*Completed: 2026-03-16*
