---
phase: 02-app-layout-shell
plan: 01
subsystem: ui
tags: [fonts, css-variables, inertia-shared-props, routing, dark-mode-removal]

requires:
  - phase: 01-foundation
    provides: Eloquent models for CctvRequest, Violation, Accident, Apprehension, WasteDisposal, ElectricalIncident

provides:
  - Self-hosted Outfit and IBM Plex Mono fonts with @font-face declarations
  - Prototype navy sidebar color palette via CSS variable overrides
  - CCTV-MES status color variables (green/red/orange/blue/navy)
  - Flash message sharing (success/error/warning) via Inertia shared props
  - Module counts sharing via Inertia shared props (lazy-loaded, auth-guarded)
  - 11 placeholder routes (7 module + 4 admin) with ComingSoon page
  - Extended NavItem type with badge and permissions fields
  - NavSection type for grouped navigation
  - Dark mode infrastructure fully removed

affects: [02-app-layout-shell, 03-cctv-footage-requests]

tech-stack:
  added: []
  patterns:
    - "Inertia lazy closures for expensive shared data (fn () => ...)"
    - "CSS variable overrides in :root for sidebar theming"
    - "Variable font @font-face with weight range (300-700)"
    - "Route::inertia placeholder pattern with shared moduleName prop"

key-files:
  created:
    - resources/js/pages/modules/ComingSoon.vue
    - public/fonts/Outfit-Variable.woff2
    - public/fonts/IBMPlexMono-Regular.woff2
    - public/fonts/IBMPlexMono-Medium.woff2
    - public/fonts/IBMPlexMono-SemiBold.woff2
  modified:
    - resources/css/app.css
    - resources/views/app.blade.php
    - resources/js/components/ui/sidebar/utils.ts
    - app/Http/Middleware/HandleInertiaRequests.php
    - bootstrap/app.php
    - routes/web.php
    - routes/settings.php
    - resources/js/types/global.d.ts
    - resources/js/types/navigation.ts
    - resources/js/layouts/settings/Layout.vue
    - resources/js/app.ts
    - resources/js/components/TwoFactorSetupModal.vue

key-decisions:
  - "Used Outfit variable font (single woff2 file for weights 300-700) instead of per-weight files for smaller payload"
  - "Kept .dark CSS block inert rather than deleting it to preserve potential future re-enablement"
  - "Removed AppearanceTabs.vue and useAppearance.ts composable along with Appearance page for clean deletion"

patterns-established:
  - "Inertia lazy shared props: use fn () => for expensive queries, guard with $request->user() check"
  - "Module placeholder routes: Route::inertia with shared moduleName prop to reusable ComingSoon.vue"
  - "Sidebar CSS variables: override in :root (not .dark) for fixed dark sidebar with light content"

requirements-completed: [LAYO-01, LAYO-06, LAYO-05]

duration: 6min
completed: 2026-03-07
---

# Phase 2 Plan 1: Theme Foundation & Backend Infrastructure Summary

**Self-hosted Outfit + IBM Plex Mono fonts, prototype navy sidebar palette via CSS variables, Inertia flash/moduleCounts sharing, 11 placeholder routes, dark mode fully removed**

## Performance

- **Duration:** 6 min
- **Started:** 2026-03-07T07:52:49Z
- **Completed:** 2026-03-07T07:59:02Z
- **Tasks:** 2
- **Files modified:** 21

## Accomplishments
- Self-hosted Outfit (variable font) and IBM Plex Mono (3 weights) with @font-face declarations and font preloading
- Prototype navy color palette (#0f1f3d) applied to sidebar via CSS variable overrides in :root, with CCTV-MES status colors
- Flash messages (success/error/warning) and module counts (6 models) shared via Inertia lazy closures
- Dark mode infrastructure completely removed: HandleAppearance middleware, useAppearance composable, AppearanceTabs component, Appearance settings page, Blade dark mode script
- 11 placeholder routes defined (7 modules + 4 admin) with ComingSoon.vue page, admin routes protected by role:admin middleware
- NavItem type extended with badge and permissions fields; NavSection type added

## Task Commits

Each task was committed atomically:

1. **Task 1: Install fonts, apply prototype CSS theme, update Blade template, fix sidebar width** - `6d5c890` (feat)
2. **Task 2: Extend HandleInertiaRequests with flash + module counts, create placeholder routes, remove dark mode infrastructure** - `fca6cf4` (feat)

## Files Created/Modified
- `public/fonts/Outfit-Variable.woff2` - Self-hosted Outfit variable font (300-700 weight range)
- `public/fonts/IBMPlexMono-Regular.woff2` - IBM Plex Mono regular weight
- `public/fonts/IBMPlexMono-Medium.woff2` - IBM Plex Mono medium weight
- `public/fonts/IBMPlexMono-SemiBold.woff2` - IBM Plex Mono semibold weight
- `resources/css/app.css` - @font-face declarations, sidebar navy CSS variables, CCTV status colors, removed Instrument Sans
- `resources/views/app.blade.php` - Removed dark mode script/styles/CDN, added font preloads
- `resources/js/components/ui/sidebar/utils.ts` - SIDEBAR_WIDTH changed from 16rem to 240px
- `resources/js/app.ts` - Removed initializeTheme() call
- `resources/js/components/TwoFactorSetupModal.vue` - Removed useAppearance dependency
- `app/Http/Middleware/HandleInertiaRequests.php` - Added flash and moduleCounts shared props
- `bootstrap/app.php` - Removed HandleAppearance middleware and appearance cookie exception
- `routes/web.php` - Added 11 placeholder routes (7 module + 4 admin)
- `routes/settings.php` - Removed appearance route
- `resources/js/layouts/settings/Layout.vue` - Removed Appearance nav item
- `resources/js/types/global.d.ts` - Extended Inertia shared props with flash and moduleCounts types
- `resources/js/types/navigation.ts` - Extended NavItem with badge/permissions, added NavSection type
- `resources/js/pages/modules/ComingSoon.vue` - Generic placeholder page component

### Deleted Files
- `app/Http/Middleware/HandleAppearance.php` - Dark mode middleware removed
- `resources/js/composables/useAppearance.ts` - Dark mode composable removed
- `resources/js/components/AppearanceTabs.vue` - Dark mode tabs component removed
- `resources/js/pages/settings/Appearance.vue` - Appearance settings page removed

## Decisions Made
- Used Outfit as a variable font (single woff2 file for weight range 300-700) instead of separate per-weight files, reducing font payload from 5 files to 1
- Kept the `.dark` CSS block in app.css as inert code rather than deleting it, preserving potential future re-enablement while having zero runtime impact
- Removed AppearanceTabs.vue component and useAppearance.ts composable alongside the Appearance page since they had no other consumers

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Removed initializeTheme() from app.ts**
- **Found during:** Task 1 (font/theme changes)
- **Issue:** app.ts imported and called initializeTheme() from useAppearance.ts which would be deleted in Task 2
- **Fix:** Removed the import and call since dark mode is no longer toggled
- **Files modified:** resources/js/app.ts
- **Verification:** npm run build succeeds
- **Committed in:** 6d5c890 (Task 1 commit)

**2. [Rule 3 - Blocking] Removed useAppearance from TwoFactorSetupModal.vue**
- **Found during:** Task 1 (scanning for useAppearance references)
- **Issue:** TwoFactorSetupModal used resolvedAppearance to conditionally invert QR code in dark mode
- **Fix:** Removed the import, const, and :style binding since theme is fixed to light
- **Files modified:** resources/js/components/TwoFactorSetupModal.vue
- **Verification:** npm run build succeeds, eslint clean
- **Committed in:** 6d5c890 (Task 1 commit)

**3. [Rule 3 - Blocking] Deleted AppearanceTabs.vue**
- **Found during:** Task 2 (removing dark mode infrastructure)
- **Issue:** AppearanceTabs.vue imported useAppearance composable which was being deleted
- **Fix:** Deleted the component (only consumer was the deleted Appearance.vue page)
- **Files modified:** resources/js/components/AppearanceTabs.vue (deleted)
- **Verification:** No remaining references found via grep
- **Committed in:** fca6cf4 (Task 2 commit)

---

**Total deviations:** 3 auto-fixed (3 blocking)
**Impact on plan:** All auto-fixes necessary to prevent build failures after dark mode removal. No scope creep.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Font foundation and CSS variables ready for sidebar restyling in Plan 02
- Flash message sharing infrastructure ready for toast component integration in Plan 02
- Module counts available in Inertia props for badge rendering in Plan 02
- All placeholder routes registered, Wayfinder routes regenerated
- Full test suite (66 tests) passes

## Self-Check: PASSED

All created files verified present. All deleted files confirmed removed. Both task commits (6d5c890, fca6cf4) found in git history.

---
*Phase: 02-app-layout-shell*
*Completed: 2026-03-07*
