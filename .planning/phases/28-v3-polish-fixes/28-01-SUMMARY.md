---
phase: 28-v3-polish-fixes
plan: 01
subsystem: ui, api
tags: [vue, typescript, laravel, dead-code, type-safety]

# Dependency graph
requires:
  - phase: 27-data-migration-cleanup
    provides: Unified incident system without legacy code
provides:
  - Clean incident listing without edit affordances
  - Correct IncidentRow.ticket_info type with id field
  - auto_fill_enforcer preserved through admin field builder round-trips
  - Dead enforcerNames query removed from IncidentController
  - Dead create-dynamic-incident gate removed from AppServiceProvider
affects: []

# Tech tracking
tech-stack:
  added: []
  patterns: []

key-files:
  created: []
  modified:
    - resources/js/pages/incidents/TypeIndex.vue
    - resources/js/types/incident.ts
    - resources/js/types/admin.ts
    - resources/js/pages/admin/incident-types/Fields.vue
    - app/Http/Controllers/IncidentController.php
    - app/Providers/AppServiceProvider.php

key-decisions:
  - "Removed unused isEnforcer, authUser, isViewer computed refs along with canEdit -- only isAdmin needed for canDelete and ticket creation"
  - "Stale Wayfinder files already deleted in prior phase -- no additional deletion needed"

patterns-established: []

requirements-completed: [INT-01, INT-02, INT-03]

# Metrics
duration: 4min
completed: 2026-03-19
---

# Phase 28 Plan 01: Integration Gaps & Dead Code Summary

**Closed 3 integration gaps (edit button removal, ticket_info.id type, auto_fill_enforcer preservation) and removed dead enforcerNames query + create-dynamic-incident gate**

## Performance

- **Duration:** 4 min
- **Started:** 2026-03-18T18:44:17Z
- **Completed:** 2026-03-18T18:48:54Z
- **Tasks:** 2
- **Files modified:** 6

## Accomplishments
- Removed Edit button from all 3 incident listing view modes (table row, card menu, view modal) plus supporting canEdit/navigateToEdit functions
- Added `id: number` to `ticket_info` type in IncidentRow, matching backend data shape for View Ticket links
- Preserved `auto_fill_enforcer` flag through admin field builder save round-trips (fieldForm, openAddDialog, openEditDialog, saveField)
- Removed dead `$enforcerNames` computation (3 DB queries) from IncidentController::create()
- Removed dead `create-dynamic-incident` gate and `registerGates()` method from AppServiceProvider
- Cleaned up unused imports (Incident model, Gate facade, User/IncidentType in AppServiceProvider)

## Task Commits

Each task was committed atomically:

1. **Task 1: Fix integration gaps (INT-01 Edit button, INT-02 ticket_info type, INT-03 auto_fill_enforcer)** - `b64c986` (fix)
2. **Task 2: Remove dead code and stale Wayfinder files** - `bf615c6` (chore)

## Files Created/Modified
- `resources/js/pages/incidents/TypeIndex.vue` - Removed Edit button, canEdit, navigateToEdit, Pencil import, unused computed refs
- `resources/js/types/incident.ts` - Added `id: number` to ticket_info type
- `resources/js/types/admin.ts` - Added `auto_fill_enforcer?: boolean` to FieldSchemaEntry
- `resources/js/pages/admin/incident-types/Fields.vue` - Preserved auto_fill_enforcer in fieldForm, openAddDialog, openEditDialog, saveField
- `app/Http/Controllers/IncidentController.php` - Removed $enforcerNames block and Incident import
- `app/Providers/AppServiceProvider.php` - Removed registerGates(), Gate import, User/IncidentType imports

## Decisions Made
- Removed `isEnforcer`, `authUser`, and `isViewer` computed refs along with `canEdit` since they were only used by the edit button flow; `isAdmin` remains for `canDelete` and ticket creation
- Stale Wayfinder files (6 old controller action files) were already deleted in Phase 27 cleanup -- no additional file deletion needed in this task

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Removed unused computed refs (isEnforcer, authUser, isViewer)**
- **Found during:** Task 1 (Edit button removal)
- **Issue:** After removing canEdit(), isEnforcer, authUser, and isViewer became dead code (only used by canEdit)
- **Fix:** Removed all three unused computed refs
- **Files modified:** resources/js/pages/incidents/TypeIndex.vue
- **Verification:** npm run build passes clean
- **Committed in:** b64c986 (Task 1 commit)

**2. [Rule 3 - Blocking] Stale Wayfinder files already deleted**
- **Found during:** Task 2
- **Issue:** Plan specified deleting 6 stale Wayfinder action files, but they were already removed in Phase 27-02 cleanup
- **Fix:** No action needed; verified files absent and index.ts clean
- **Verification:** ls confirmed files not present; index.ts has no stale references
- **Committed in:** N/A (no change needed)

---

**Total deviations:** 2 (1 auto-fixed dead code, 1 already-resolved prerequisite)
**Impact on plan:** Minimal. Auto-fix was necessary for correctness. Stale file deletion was already done.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- All integration gaps closed; v3.0 milestone ships clean
- Ready for 28-02 plan (if any remaining polish items)

## Self-Check: PASSED

All 6 modified files confirmed present. Both task commits (b64c986, bf615c6) verified in git log.

---
*Phase: 28-v3-polish-fixes*
*Completed: 2026-03-19*
