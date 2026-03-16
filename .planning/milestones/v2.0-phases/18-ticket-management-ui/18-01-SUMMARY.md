---
phase: 18-ticket-management-ui
plan: 01
subsystem: api
tags: [controller, form-request, excel-export, inertia, role-scoping, typescript, status-badge]

# Dependency graph
requires:
  - phase: 16-ticket-data-model-service-layer
    provides: Ticket model, TicketService, TicketStatus enum, TicketFactory
  - phase: 15-department-admin-crud
    provides: Department model and factory
provides:
  - TicketController with index, show, assign, transition, export endpoints
  - AssignTicketRequest and TransitionTicketRequest FormRequest classes
  - TicketExport Maatwebsite Excel export class
  - 5 ticket routes registered in web.php
  - department_id FK on users table with User.department() relationship
  - TypeScript interfaces (TicketData, TicketDetail, TimelineEntry, TicketSummary, DepartmentPerformanceRow)
  - StatusBadge assigned (purple) and in_progress (amber) variants
  - Stub Vue pages for tickets/Index and tickets/Show
  - 18 passing feature tests covering all endpoints and role permutations
affects: [18-02, 18-03, 18-04, 19-public-tracking, 20-sms-integration]

# Tech tracking
tech-stack:
  added: []
  patterns: [enforcer-department-scoping, role-gated-phone-visibility, enforcer-no-department-guard]

key-files:
  created:
    - app/Http/Controllers/TicketController.php
    - app/Http/Requests/Ticket/AssignTicketRequest.php
    - app/Http/Requests/Ticket/TransitionTicketRequest.php
    - app/Exports/TicketExport.php
    - database/migrations/2026_03_16_195727_add_department_id_to_users_table.php
    - resources/js/types/ticket.ts
    - resources/js/pages/tickets/Index.vue
    - resources/js/pages/tickets/Show.vue
    - tests/Feature/TicketControllerTest.php
  modified:
    - app/Models/User.php
    - resources/js/components/StatusBadge.vue
    - routes/web.php

key-decisions:
  - "Enforcer with null department_id sees empty ticket list with enforcerNoDepartment=true flag (whereRaw('1=0') guard) instead of seeing all null-department tickets"
  - "Stub Vue pages created for Inertia rendering to unblock backend tests; full UI built in Plan 02"

patterns-established:
  - "Enforcer scoping: whereRaw('1=0') when department_id is null to prevent accidental data leakage"
  - "Role-gated phone: canSeePhone boolean computed server-side, reporter_phone nulled for enforcer/viewer"
  - "through() transform on paginated results to add incident_type_label and strip sensitive fields"

requirements-completed: [TKUI-01, TKUI-02, TKUI-03, ASGN-02, ASGN-03, ASGN-04]

# Metrics
duration: 8min
completed: 2026-03-16
---

# Phase 18 Plan 01: Backend API & Types Summary

**TicketController with 5 endpoints (index/show/assign/transition/export), enforcer department scoping, role-gated phone visibility, Maatwebsite Excel export, TypeScript types, and StatusBadge variants -- 18 feature tests green**

## Performance

- **Duration:** 8 min
- **Started:** 2026-03-16T11:57:18Z
- **Completed:** 2026-03-16T12:05:23Z
- **Tasks:** 2
- **Files modified:** 12

## Accomplishments
- Built complete TicketController with index (paginated, filtered, enforcer-scoped), show (with timeline and role-gated data), assign, transition, and export endpoints
- Created AssignTicketRequest (admin/operator only) and TransitionTicketRequest (all except viewer) FormRequest classes
- Created TicketExport with Maatwebsite Excel (FromQuery, WithHeadings, WithMapping) following CctvRequestExport pattern
- Added department_id FK to users table and department() BelongsTo relationship on User model
- Created TypeScript interfaces (TicketData, TicketDetail, TimelineEntry, TicketSummary, DepartmentPerformanceRow) for frontend consumption
- Added assigned (purple) and in_progress (amber) variants to StatusBadge component
- 18 Pest feature tests covering all endpoints, role-based access control, enforcer scoping, and filter functionality

## Task Commits

Each task was committed atomically:

1. **Task 1 (RED): Failing tests for TicketController** - `cd79c67` (test)
2. **Task 1 (GREEN): TicketController backend implementation** - `e78bacf` (feat)
3. **Task 2: TypeScript types and StatusBadge variants** - `8707863` (feat)

## Files Created/Modified
- `app/Http/Controllers/TicketController.php` - Full controller with index, show, assign, transition, export endpoints
- `app/Http/Requests/Ticket/AssignTicketRequest.php` - Validates department_id, authorizes admin/operator
- `app/Http/Requests/Ticket/TransitionTicketRequest.php` - Validates status + note, authorizes non-viewer
- `app/Exports/TicketExport.php` - Maatwebsite Excel export with filter support and enforcer scoping
- `database/migrations/2026_03_16_195727_add_department_id_to_users_table.php` - Adds nullable department_id FK
- `app/Models/User.php` - Added department_id to fillable and department() BelongsTo relationship
- `routes/web.php` - Registered 5 ticket routes (index, export, show, assign, transition)
- `resources/js/types/ticket.ts` - TypeScript interfaces for ticket data structures
- `resources/js/components/StatusBadge.vue` - Added assigned and in_progress variants with dot colors
- `resources/js/pages/tickets/Index.vue` - Stub page for Inertia rendering
- `resources/js/pages/tickets/Show.vue` - Stub page for Inertia rendering
- `tests/Feature/TicketControllerTest.php` - 18 Pest feature tests

## Decisions Made
- Enforcer with null department_id sees empty list with `enforcerNoDepartment=true` flag using `whereRaw('1=0')` guard, preventing accidental data leakage when admin hasn't assigned the enforcer to a department yet
- Created stub Vue pages (Index.vue, Show.vue) to unblock backend testing -- full UI implementation is in Plan 02

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed enforcer null department_id returning all null-department tickets**
- **Found during:** Task 1 (TDD GREEN phase)
- **Issue:** When enforcer has `department_id = null`, the query `where('department_id', null)` matched all tickets with null department_id instead of returning empty results
- **Fix:** Added separate `whereRaw('1=0')` guard when enforcer has no department, preventing any tickets from being returned
- **Files modified:** app/Http/Controllers/TicketController.php
- **Verification:** Test "enforcer without department_id sees empty list with flag" passes
- **Committed in:** e78bacf (Task 1 GREEN commit)

---

**Total deviations:** 1 auto-fixed (1 bug)
**Impact on plan:** Essential fix for data isolation correctness. No scope creep.

## Issues Encountered
- Vite manifest did not contain ticket Vue pages, causing 500 errors in feature tests. Resolved by creating stub Vue pages and running `npm run build` to update the manifest.

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Backend API surface complete with all 5 endpoints functional
- TypeScript types ready for frontend consumption in Plans 02/03
- StatusBadge variants ready for ticket status rendering
- Stub Vue pages in place, ready for full UI implementation in Plan 02
- Feature tests provide regression safety net for frontend work

## Self-Check: PASSED

All 10 key files verified present. All 3 task commits (cd79c67, e78bacf, 8707863) verified in git log.
