---
phase: 18-ticket-management-ui
plan: 04
subsystem: dashboard, admin
tags: [ticket-metrics, dashboard-widgets, tanstack-table, department-performance, user-management]

# Dependency graph
requires:
  - phase: 18-01
    provides: "Ticket model, TicketStatus enum, ticket types (TicketSummary, DepartmentPerformanceRow)"
provides:
  - "DashboardService.getTicketSummary() and getTicketsByDepartment() methods"
  - "TicketSummaryCards and DepartmentPerformance dashboard components"
  - "User management department_id CRUD support"
affects: [18-ticket-management-ui, 19-sms-notifications]

# Tech tracking
tech-stack:
  added: []
  patterns: ["PHP-level avg calculation for SQLite compatibility", "morph-based barangay filtering on tickets"]

key-files:
  created:
    - resources/js/components/dashboard/TicketSummaryCards.vue
    - resources/js/components/dashboard/DepartmentPerformance.vue
    - tests/Feature/DashboardTicketTest.php
  modified:
    - app/Services/DashboardService.php
    - app/Http/Controllers/DashboardController.php
    - app/Models/Department.php
    - app/Http/Controllers/Admin/UserController.php
    - app/Http/Requests/Admin/StoreUserRequest.php
    - app/Http/Requests/Admin/UpdateUserRequest.php
    - resources/js/pages/Dashboard.vue
    - resources/js/types/dashboard.ts
    - resources/js/pages/admin/users/Index.vue
    - resources/js/types/admin.ts

key-decisions:
  - "Used PHP-level diffInMinutes calculation for avg resolution hours instead of SQL TIMESTAMPDIFF for SQLite test compatibility"
  - "Department performance table placed after Row 4 (BarangayTable + ActivityFeed) with v-if guard on non-empty data"

patterns-established:
  - "Ticket date filtering via applyTicketDateFilter helper with morph-based barangay scoping"
  - "TicketSummaryCards follows SummaryCards 4-card grid pattern with justify-between layout"

requirements-completed: [TKUI-04, ASGN-05]

# Metrics
duration: 8min
completed: 2026-03-16
---

# Phase 18 Plan 04: Dashboard Ticket Metrics Summary

**Dashboard ticket summary cards (Open/Assigned/In Progress/Avg Resolution), department performance table with TanStack sorting, and user management department_id CRUD**

## Performance

- **Duration:** 8 min
- **Started:** 2026-03-16T12:08:26Z
- **Completed:** 2026-03-16T12:16:01Z
- **Tasks:** 2
- **Files modified:** 13

## Accomplishments
- DashboardService with getTicketSummary() and getTicketsByDepartment() methods supporting year/month/barangay filters
- TicketSummaryCards component with 4 metric cards and DepartmentPerformance component with sortable TanStack Table
- User management extended with department_id in create/edit forms, table column, and validation rules
- 7 feature tests covering status counts, avg resolution, filters, and role-based visibility

## Task Commits

Each task was committed atomically:

1. **Task 1: DashboardService ticket methods + tests (TDD)** - `69b6016` (test: RED), `adefa6f` (feat: GREEN)
2. **Task 2: Frontend components + user management UI** - `89463dd` (feat)

**Plan metadata:** pending (docs: complete plan)

_Note: Task 1 followed TDD flow with separate test and implementation commits_

## Files Created/Modified
- `app/Services/DashboardService.php` - Added getTicketSummary(), getTicketsByDepartment(), applyTicketDateFilter()
- `app/Http/Controllers/DashboardController.php` - Pass ticketSummary and departmentPerformance to Inertia
- `app/Models/Department.php` - Added tickets() HasMany relationship
- `app/Http/Controllers/Admin/UserController.php` - department_id in store/update, departments prop in index
- `app/Http/Requests/Admin/StoreUserRequest.php` - Added department_id validation
- `app/Http/Requests/Admin/UpdateUserRequest.php` - Added department_id validation
- `resources/js/components/dashboard/TicketSummaryCards.vue` - 4-card ticket metrics row
- `resources/js/components/dashboard/DepartmentPerformance.vue` - Department performance TanStack Table
- `resources/js/pages/Dashboard.vue` - Integrated both new components
- `resources/js/types/dashboard.ts` - Extended DashboardProps with ticket types
- `resources/js/types/admin.ts` - Added department_id and department to AdminUser
- `resources/js/pages/admin/users/Index.vue` - Department column, dropdown in create/edit modals
- `tests/Feature/DashboardTicketTest.php` - 7 tests for dashboard ticket data

## Decisions Made
- Used PHP-level diffInMinutes calculation for avg resolution hours instead of SQL TIMESTAMPDIFF for SQLite test compatibility
- Department performance table placed after Row 4 with v-if guard on non-empty data (admin/operator only via backend role check)
- Carbon diffInMinutes direction: `assigned_at->diffInMinutes(resolved_at)` for positive values

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed Carbon diffInMinutes direction**
- **Found during:** Task 1 (GREEN phase)
- **Issue:** `resolved_at->diffInMinutes(assigned_at)` returned negative value (-3 instead of 3)
- **Fix:** Swapped to `assigned_at->diffInMinutes(resolved_at)` for correct positive direction
- **Files modified:** app/Services/DashboardService.php
- **Verification:** DashboardTicketTest avg_resolution_hours test passes with correct value
- **Committed in:** adefa6f (Task 1 GREEN commit)

**2. [Rule 1 - Bug] Fixed float comparison in avg_resolution_hours test**
- **Found during:** Task 1 (GREEN phase)
- **Issue:** PHP round() returns int when result is whole number (3 vs 3.0), strict comparison failed
- **Fix:** Used closure comparison `fn ($value) => (float) $value === 3.0` instead of direct 3.0
- **Files modified:** tests/Feature/DashboardTicketTest.php
- **Verification:** Test passes with correct type-safe comparison
- **Committed in:** adefa6f (Task 1 GREEN commit)

---

**Total deviations:** 2 auto-fixed (2 bugs)
**Impact on plan:** Both auto-fixes necessary for correctness. No scope creep.

## Issues Encountered
None beyond the auto-fixed deviations above.

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Dashboard fully equipped with ticket metrics and department performance
- User management supports enforcer-department assignment for ticket scoping
- Phase 18 plans 02 and 03 (ticket list/detail UI) can proceed independently

## Self-Check: PASSED

All 3 created files verified. All 3 commit hashes verified.

---
*Phase: 18-ticket-management-ui*
*Completed: 2026-03-16*
