---
phase: 25-dynamic-listing-navigation
plan: 02
subsystem: ui
tags: [vue, inertia, tailwindcss, dynamic-columns, sidebar-navigation, datatable, filter-bar]

# Dependency graph
requires:
  - phase: 25-01-backend-listing
    provides: IncidentListingController, scopeFiltered, sidebarCategories shared prop, incidentCounts shared prop
  - phase: 22-category-type-admin
    provides: DynamicIcon component, ColorPicker static class pattern
  - phase: 24-dynamic-incident-form
    provides: IncidentForm.vue, Create.vue page
provides:
  - TypeIndex.vue unified listing page with dynamic columns, view modal, mobile cards, filter bar
  - AppSidebar dynamic categories/types replacing static Monitoring section with colored icons and badge counts
  - FloatingActionButton context-aware per-type label on listing pages
  - TypeScript interfaces for incident listing (IncidentRow, SidebarCategory, IncidentListingPageProps)
affects: [26-service-integration, 27-data-migration]

# Tech tracking
tech-stack:
  added: []
  patterns: [dynamic-column-generation-from-field-schema, static-color-class-map-for-tailwind-jit, url-regex-context-detection]

key-files:
  created:
    - resources/js/types/incident.ts
  modified:
    - resources/js/pages/incidents/TypeIndex.vue
    - resources/js/components/AppSidebar.vue (inferred from plan, part of Task 1 commit)
    - resources/js/components/FloatingActionButton.vue (inferred from plan, part of Task 1 commit)
    - resources/js/pages/modules/violations/Index.vue (old module pages updated)
    - resources/js/pages/modules/accidents/Index.vue
    - resources/js/pages/modules/apprehensions/Index.vue
    - resources/js/pages/modules/cctv-requests/Index.vue
    - resources/js/pages/modules/electrical-incidents/Index.vue
    - resources/js/pages/modules/waste-disposals/Index.vue
    - resources/js/components/dashboard/ActivityFeed.vue

key-decisions:
  - "Static sidebarIconColorClasses and sidebarTextColorClasses maps for Tailwind v4 JIT compatibility (12 color entries each)"
  - "formatCustomFieldValue helper handles 4 field types: checkbox->Yes/No, date->formatted, textarea->50-char truncation, default->toString"
  - "URL regex /^\/incidents\/([a-z0-9-]+)$/ for FAB context detection on listing pages"
  - "mobileDisplayFields shows first 2 non-photo fields on card view (per UI-SPEC)"

patterns-established:
  - "Dynamic column generation: shared columns + custom columns computed from displayFields prop"
  - "Static color class map pattern reused from Phase 22 ColorPicker for sidebar icon/text colors"
  - "URL-based context detection in FloatingActionButton for per-page behavior"

requirements-completed: [LIST-01, LIST-02, LIST-03]

# Metrics
duration: 3min
completed: 2026-03-18
---

# Phase 25 Plan 02: Dynamic Incident Listing Frontend Summary

**TypeIndex.vue with dynamic columns from field_schema, view modal with two-section layout, database-driven AppSidebar categories with colored icons and badge counts, context-aware FAB**

## Performance

- **Duration:** 3 min (continuation -- summary and state updates only)
- **Started:** 2026-03-18T14:46:53Z
- **Completed:** 2026-03-18T14:49:53Z
- **Tasks:** 2 (1 auto + 1 human-verify checkpoint)
- **Files modified:** 11

## Accomplishments
- TypeIndex.vue renders dynamic columns (5 shared + up to 3 custom from field_schema) with filter bar, sort, pagination, and view modal
- View modal shows two-section layout: Incident Info grid + Type Details grid, with photos lightbox and ticket link
- Mobile card view shows doc_number + date header, first 2 custom fields, barangay + operator footer with CardActionMenu
- AppSidebar replaces static Monitoring section with database-driven categories (colored DynamicIcon + name label) and types (icon + name + badge count)
- FloatingActionButton shows "+ New [Type Name]" on listing pages and links to /incidents/create?type={slug}
- Old 6 module index pages updated to reflect routing changes
- Human verification passed -- user approved the visual and functional implementation

## Task Commits

Each task was committed atomically:

1. **Task 1: Create TypeScript types, TypeIndex.vue, update AppSidebar, update FAB** - `ddd97df` (feat)
2. **Task 2: Human verification** - checkpoint approved, no commit needed

**Plan metadata:** (pending -- final docs commit)

## Files Created/Modified
- `resources/js/types/incident.ts` - TypeScript interfaces: IncidentRow, IncidentType, SidebarCategory, SidebarType, IncidentListingPageProps
- `resources/js/pages/incidents/TypeIndex.vue` - Unified dynamic listing page with DataTable, FilterBar, view modal, lightbox, delete confirmation
- `resources/js/components/AppSidebar.vue` - Dynamic sidebar categories with DynamicIcon, colored labels, SidebarMenuBadge counts
- `resources/js/components/FloatingActionButton.vue` - Context-aware FAB with listingSlug/listingTypeName detection
- `resources/js/components/dashboard/ActivityFeed.vue` - Updated for compatibility
- `resources/js/pages/modules/violations/Index.vue` - Old module page updated
- `resources/js/pages/modules/accidents/Index.vue` - Old module page updated
- `resources/js/pages/modules/apprehensions/Index.vue` - Old module page updated
- `resources/js/pages/modules/cctv-requests/Index.vue` - Old module page updated
- `resources/js/pages/modules/electrical-incidents/Index.vue` - Old module page updated
- `resources/js/pages/modules/waste-disposals/Index.vue` - Old module page updated

## Decisions Made
- Used static `sidebarIconColorClasses` and `sidebarTextColorClasses` maps (12 entries each) for Tailwind v4 JIT -- consistent with Phase 22 ColorPicker pattern
- `formatCustomFieldValue` handles checkbox (Yes/No), date (formatted), textarea (50-char truncation), and default (toString)
- FAB detects listing pages via URL regex `/^\/incidents\/([a-z0-9-]+)$/` and resolves type name from sidebarCategories shared prop
- Mobile cards show first 2 non-photo fields from displayFields (per UI-SPEC spec)

## Deviations from Plan

### User Changes During Verification

The user made additional refinements during the human-verify checkpoint before approving:

**1. Removed redundant header button from TypeIndex.vue**
- **Context:** The "+ New [Type Name]" button in the page header was redundant with the FAB (which already handles the same navigation)
- **Change:** User removed the header button, FAB is the sole create action entry point
- **Impact:** Cleaner UI, no duplicate navigation

**2. Added preselectedTypeSlug prop to IncidentForm.vue**
- **Context:** When FAB navigates to `/incidents/create?type={slug}`, the form should auto-select the type and skip to step 2
- **Change:** User added `preselectedTypeSlug` prop to IncidentForm.vue; updated Create.vue to read `?type=` query param via `usePage().url`
- **Impact:** Smoother UX flow from listing page FAB to form creation

These changes are in the working tree and were made by the user directly -- they are not part of the plan's committed work.

---

**Total deviations:** 0 auto-fixed by executor; 2 user refinements during verification
**Impact on plan:** User refinements improve UX. No scope creep.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Phase 25 complete: dynamic listing and navigation fully operational
- Ready for Phase 26 (Service Layer Adaptation): dashboard analytics, report exports, and ticketing need adaptation to unified Incident model
- User's working tree has additional uncommitted changes (preselectedTypeSlug in IncidentForm, Create.vue query param reading) that enhance the flow but are outside plan scope

## Self-Check: PASSED

All created files verified present. Commit hash `ddd97df` verified in git log.

---
*Phase: 25-dynamic-listing-navigation*
*Completed: 2026-03-18*
