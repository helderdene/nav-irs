---
phase: 14-convert-table-rows-to-mobile-card-view-for-enforcers
plan: 01
subsystem: ui
tags: [vue, responsive, mobile, card-view, dropdown-menu, tailwindcss]

# Dependency graph
requires:
  - phase: 03-shared-components
    provides: DataTable, Skeleton, DropdownMenu UI primitives
provides:
  - DataTable card slot API with sortOptions prop for responsive mobile card view
  - CardActionMenu component for three-dot action menus on mobile cards
affects: [14-02-PLAN (module card templates), all 6 module Index pages]

# Tech tracking
tech-stack:
  added: []
  patterns: [responsive card slot in DataTable, CardActionMenu for mobile actions]

key-files:
  created:
    - resources/js/components/CardActionMenu.vue
  modified:
    - resources/js/components/DataTable.vue

key-decisions:
  - "Used native select element for mobile sort dropdown to match DataTablePagination per-page selector styling"
  - "Card list iterates over props.data directly instead of TanStack row model for simplicity"
  - "Card wrapper divs use id=row-{id} for highlight-pulse animation compatibility"

patterns-established:
  - "Card slot API: DataTable accepts #card scoped slot with item prop, renders on mobile when provided"
  - "CardActionMenu: reusable three-dot menu with canEdit/canDelete props, default slot for custom items"

requirements-completed: [MOBILE-CARD-01]

# Metrics
duration: 3min
completed: 2026-03-08
---

# Phase 14 Plan 01: DataTable Card Slot & CardActionMenu Summary

**Responsive DataTable with card slot API, mobile sort dropdown, and three-dot CardActionMenu using shadcn-vue DropdownMenu**

## Performance

- **Duration:** 3 min
- **Started:** 2026-03-08T15:27:01Z
- **Completed:** 2026-03-08T15:30:15Z
- **Tasks:** 2
- **Files modified:** 2

## Accomplishments
- Created CardActionMenu component with DropdownMenu, canEdit/canDelete props, edit/delete emits, default slot for extra items, and @click.stop event isolation
- Extended DataTable with responsive card slot that hides table on mobile (hidden md:block) and shows card list (md:hidden) when #card slot is provided
- Added mobile sort dropdown with A-Z/Z-A options per field, integrated with existing SortingState management
- Card loading skeleton and empty state render correctly on mobile
- Admin pages completely unaffected (no card slot = identical behavior)

## Task Commits

Each task was committed atomically:

1. **Task 1: Create CardActionMenu component** - `696cbec` (feat)
2. **Task 2: Extend DataTable with responsive card slot and sort dropdown** - `6b31b69` (feat)

## Files Created/Modified
- `resources/js/components/CardActionMenu.vue` - Three-dot dropdown menu for card edit/delete actions with default slot for custom items
- `resources/js/components/DataTable.vue` - Extended with card slot, sortOptions prop, mobile sort dropdown, card loading skeleton, card empty state

## Decisions Made
- Used native select element for mobile sort dropdown to match existing DataTablePagination per-page selector styling pattern
- Card list iterates over props.data directly (not table.getRowModel().rows) since cards do not need TanStack row model
- Card wrapper divs use id="row-{id}" attribute for existing highlight-pulse onMounted animation compatibility on mobile
- Used computed currentSortValue to reflect sorting state in the select dropdown
- Used lastIndexOf to parse sort value (handles column IDs containing hyphens)

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered
- Pre-existing memory exhaustion error in a zipstream unit test (unrelated to changes, not introduced by this plan)
- Pre-existing vue-tsc type errors in FormSelect.vue and multiple Index.vue files (operator_id cast), not related to DataTable or CardActionMenu

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness
- DataTable card slot API ready for Plan 14-02 to add card templates to all 6 module Index pages
- CardActionMenu ready to be used in each module's card template with role-permissioned canEdit/canDelete props

## Self-Check: PASSED

- CardActionMenu.vue: FOUND (65 lines, min 30)
- DataTable.vue: FOUND (264 lines, min 80)
- Commit 696cbec: FOUND
- Commit 6b31b69: FOUND

---
*Phase: 14-convert-table-rows-to-mobile-card-view-for-enforcers*
*Completed: 2026-03-08*
