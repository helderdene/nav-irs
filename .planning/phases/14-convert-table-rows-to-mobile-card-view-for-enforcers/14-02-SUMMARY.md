---
phase: 14-convert-table-rows-to-mobile-card-view-for-enforcers
plan: 02
subsystem: ui
tags: [vue, responsive, mobile, card-view, tailwindcss, status-badge]

# Dependency graph
requires:
  - phase: 14-convert-table-rows-to-mobile-card-view-for-enforcers
    provides: DataTable card slot API, CardActionMenu component (Plan 01)
provides:
  - Mobile card templates for all 6 module Index pages with module-specific fields
  - Sort options per module for mobile sort dropdown
  - CCTV Requests card with workflow actions in CardActionMenu
  - Violations tab-conditional card rendering (With OVR vs Without OVR)
affects: []

# Tech tracking
tech-stack:
  added: []
  patterns: [per-module card template via DataTable #card slot, tab-conditional card fields]

key-files:
  created: []
  modified:
    - resources/js/pages/modules/cctv-requests/Index.vue
    - resources/js/pages/modules/violations/Index.vue
    - resources/js/pages/modules/accidents/Index.vue
    - resources/js/pages/modules/apprehensions/Index.vue
    - resources/js/pages/modules/waste-disposals/Index.vue
    - resources/js/pages/modules/electrical-incidents/Index.vue

key-decisions:
  - "Card list iterates props.data via DataTable card slot for all 6 modules consistently"
  - "CCTV Requests CardActionMenu uses default slot for workflow actions (Submit/Approve/Close)"
  - "Violations card uses v-if/v-else on currentTab for tab-conditional field rendering"

patterns-established:
  - "Module card template pattern: doc# + date header, module-specific fields, status badges, CardActionMenu"
  - "Sort options array defined per module matching key sortable columns"

requirements-completed: [MOBILE-CARD-02]

# Metrics
duration: 3min
completed: 2026-03-08
---

# Phase 14 Plan 02: Module Card Templates Summary

**Mobile card templates for all 6 module index pages with module-specific fields, status badges, sort options, and CCTV workflow actions in three-dot menu**

## Performance

- **Duration:** 3 min
- **Started:** 2026-03-08T15:31:04Z
- **Completed:** 2026-03-08T15:45:24Z
- **Tasks:** 2
- **Files modified:** 6

## Accomplishments
- Added card templates to all 6 module Index pages via DataTable #card slot with consistent header (doc# + date) and module-specific key fields
- CCTV Requests cards include workflow actions (Submit for Approval, Approve, Close) in CardActionMenu default slot with role-based visibility
- Violations cards conditionally render fields based on active tab (With OVR shows enforcer_name, Without OVR shows outcome badge)
- Accidents, Apprehensions, Waste Disposals, and Electrical Incidents all have tailored card layouts showing their most relevant fields
- Defined sort options per module for the mobile sort dropdown
- User visually verified all 6 modules render correctly on mobile and desktop

## Task Commits

Each task was committed atomically:

1. **Task 1: Add card templates to all 6 module Index pages** - `40def1a` (feat)
2. **Task 2: Verify mobile card view across all modules** - checkpoint:human-verify (approved)

## Files Created/Modified
- `resources/js/pages/modules/cctv-requests/Index.vue` - Card template with case_type, requesting_party, result + status badges, workflow actions in menu
- `resources/js/pages/modules/violations/Index.vue` - Tab-conditional card template (with-ovr: enforcer, without-ovr: outcome badge)
- `resources/js/pages/modules/accidents/Index.vue` - Card template with party_type badge, vehicles_involved, location
- `resources/js/pages/modules/apprehensions/Index.vue` - Card template with violation_type, plate_number, ovr_number
- `resources/js/pages/modules/waste-disposals/Index.vue` - Card template with location, action_taken, cleanup status badge
- `resources/js/pages/modules/electrical-incidents/Index.vue` - Card template with location, action_taken

## Decisions Made
- Followed Plan 14-01 patterns consistently: card list iterates props.data via DataTable card slot
- CCTV Requests CardActionMenu uses default slot for workflow-specific actions with DropdownMenuSeparator before Edit/Delete
- Violations card uses v-if/v-else on currentTab for tab-conditional rendering (shared doc# + date header)

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness
- All 14 phases complete. Mobile card view is the final planned feature.
- All module index pages now render responsively: cards on mobile, tables on desktop.

## Self-Check: PASSED

- cctv-requests/Index.vue: FOUND
- violations/Index.vue: FOUND
- accidents/Index.vue: FOUND
- apprehensions/Index.vue: FOUND
- waste-disposals/Index.vue: FOUND
- electrical-incidents/Index.vue: FOUND
- Commit 40def1a: FOUND

---
*Phase: 14-convert-table-rows-to-mobile-card-view-for-enforcers*
*Completed: 2026-03-08*
