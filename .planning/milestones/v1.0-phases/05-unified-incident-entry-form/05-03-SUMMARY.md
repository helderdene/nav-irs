---
phase: 05-unified-incident-entry-form
plan: 03
subsystem: ui
tags: [vue3, inertia, fab, keyboard-shortcut, sidebar-navigation, css-animation, highlight-pulse]

# Dependency graph
requires:
  - phase: 05-unified-incident-entry-form
    provides: IncidentForm wizard at /incidents/create, IncidentController create/store endpoints
  - phase: 02-app-layout-and-shell
    provides: AppSidebarLayout, AppSidebar with sectioned navigation
  - phase: 04-cctv-footage-requests
    provides: CCTV Requests Index.vue page with DataTable for highlight-pulse target
provides:
  - FloatingActionButton.vue pill-shaped FAB on all authenticated pages
  - Ctrl/Cmd+N keyboard shortcut for quick form access
  - "Log Incident" sidebar navigation item above module links
  - highlight-pulse CSS animation on CCTV Requests index after save redirect
  - DataTable row ID attributes for scroll-to-highlight targeting
affects: [06, 07, 08]

# Tech tracking
tech-stack:
  added: []
  patterns: [global-fab-component, keyboard-shortcut-lifecycle, flash-highlight-scroll]

key-files:
  created:
    - resources/js/components/FloatingActionButton.vue
  modified:
    - resources/js/layouts/app/AppSidebarLayout.vue
    - resources/js/components/AppSidebar.vue
    - resources/js/pages/modules/cctv-requests/Index.vue
    - resources/js/components/DataTable.vue
    - resources/css/app.css
    - app/Http/Middleware/HandleInertiaRequests.php
    - resources/js/types/global.d.ts

key-decisions:
  - "FAB hides itself on /incidents/create page to avoid redundant navigation"
  - "Keyboard shortcut uses both metaKey (Mac Cmd) and ctrlKey (Windows/Linux Ctrl) for cross-platform support"
  - "DataTable assigns row IDs (row-{id}) generically so highlight-pulse works for any future module index page"

patterns-established:
  - "Flash highlight pattern: redirect with highlight flash -> index page detects ID -> scroll into view -> add CSS class -> auto-remove after animation"
  - "Global keyboard shortcut pattern: addEventListener in onMounted, removeEventListener in onUnmounted, with page check to prevent duplicate navigation"

requirements-completed: [UNIF-01, UNIF-10, UNIF-12]

# Metrics
duration: 5min
completed: 2026-03-08
---

# Phase 5 Plan 03: Layout Integration Summary

**FAB button, Ctrl/Cmd+N shortcut, sidebar "Log Incident" link, and highlight-pulse animation wiring the unified form into the application shell with 3 entry points and post-save feedback**

## Performance

- **Duration:** 5 min
- **Started:** 2026-03-07T20:44:00Z
- **Completed:** 2026-03-07T20:55:21Z
- **Tasks:** 2 (1 auto + 1 checkpoint:human-verify)
- **Files modified:** 8

## Accomplishments
- Pill-shaped FloatingActionButton renders on all authenticated pages, auto-hides on /incidents/create
- Ctrl/Cmd+N keyboard shortcut navigates to unified form from any page with proper lifecycle cleanup
- "Log Incident" added as prominent top-level sidebar navigation item with Plus icon above module links
- CCTV Requests index highlights newly created records with blue pulse-fade animation after save redirect
- DataTable rows have generic ID attributes enabling highlight-pulse for all future module index pages
- Human verification of full end-to-end flow approved: FAB, shortcut, sidebar, form wizard, save, redirect, highlight

## Task Commits

Each task was committed atomically:

1. **Task 1: FAB button, keyboard shortcut, sidebar nav item, and highlight-pulse** - `3163a8c` (feat)
2. **Task 2: Human verification checkpoint** - approved (no commit, verification only)

## Files Created/Modified
- `resources/js/components/FloatingActionButton.vue` - Pill-shaped FAB with Plus icon + "Log Incident" text, auto-hides on form page
- `resources/js/layouts/app/AppSidebarLayout.vue` - FAB import/render + Ctrl/Cmd+N keyboard shortcut handler
- `resources/js/components/AppSidebar.vue` - "Log Incident" top-level nav item with Plus icon
- `resources/js/pages/modules/cctv-requests/Index.vue` - Flash highlight detection, scroll-to-row, pulse animation
- `resources/js/components/DataTable.vue` - Generic row ID attributes (row-{id}) for highlight targeting
- `resources/css/app.css` - highlightPulse keyframe animation and .highlight-pulse class
- `app/Http/Middleware/HandleInertiaRequests.php` - Flash highlight prop sharing to frontend
- `resources/js/types/global.d.ts` - TypeScript type for highlight flash prop

## Decisions Made
- FAB hides itself when user is already on /incidents/create to avoid redundant navigation
- Keyboard shortcut checks both metaKey (Mac Cmd) and ctrlKey (Windows/Linux Ctrl) for cross-platform compatibility
- DataTable assigns row IDs generically (`row-{record.id}`) so the highlight-pulse pattern is reusable for all module index pages, not just CCTV Requests

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Phase 5 complete: unified incident entry form fully wired into the application shell
- All 3 entry points functional (FAB, sidebar, Ctrl+N) on every authenticated page
- 5-step wizard submits to all 7 module tables with correct routing and doc numbers
- Post-save highlight-pulse feedback works on CCTV Requests index, pattern reusable for Phases 6-8
- Phases 6, 7, 8 (module index pages) can now proceed -- they only need their own index/filter/export pages since creation goes through the unified form

## Self-Check: PASSED

- All 8 files verified present on disk
- Commit 3163a8c verified in git log
- Human verification checkpoint approved by user

---
*Phase: 05-unified-incident-entry-form*
*Completed: 2026-03-08*
