---
phase: 26-service-layer-adaptation
plan: 01
subsystem: dashboard
tags: [dashboard, charts, inertia, vue, chart.js, dynamic-types, unified-incident]

requires:
  - phase: 21-schema-foundation
    provides: Unified Incident model, IncidentType, IncidentCategory models
  - phase: 22-admin-crud
    provides: IncidentType CRUD with field_schema, icon, category color
  - phase: 25-dynamic-listing-navigation
    provides: Dynamic sidebar, DynamicIcon.vue, static colorClasses pattern

provides:
  - Rewritten DashboardService querying unified incidents table with groupBy incident_type_id
  - Rewritten DashboardController with incident_type_id and incident_category_id filter support
  - Dynamic SummaryCards, MonthlyTrendChart, IncidentsByTypeChart Vue components
  - Enforcer dashboard querying unified Incident model by allowed_roles
  - DynamicDashboardTest with 10 comprehensive Pest tests

affects: [26-02-reports, 26-03-ticketing, 27-data-migration]

tech-stack:
  added: []
  patterns:
    - "summaryCardColorClasses static map for 12 colors (Tailwind v4 JIT safe)"
    - "chartColorMap hex map for Chart.js dataset coloring from category color"
    - "getTypeCounts grouped query pattern replacing N+1 per-module queries"

key-files:
  created:
    - resources/js/components/dashboard/MonthlyTrendChart.vue
    - resources/js/components/dashboard/IncidentsByTypeChart.vue
    - tests/Feature/DynamicIncident/DynamicDashboardTest.php
  modified:
    - app/Services/DashboardService.php
    - app/Http/Controllers/DashboardController.php
    - app/Models/Barangay.php
    - app/Models/Operator.php
    - resources/js/types/dashboard.ts
    - resources/js/pages/Dashboard.vue
    - resources/js/pages/EnforcerDashboard.vue
    - resources/js/components/dashboard/SummaryCards.vue
    - resources/js/components/dashboard/DashboardFilters.vue
    - resources/js/components/dashboard/ActivityFeed.vue
    - resources/js/components/dashboard/BarangayTable.vue
    - resources/js/components/dashboard/OperatorTable.vue
    - tests/Feature/DashboardTest.php
    - tests/Feature/DashboardTicketTest.php

key-decisions:
  - "Single grouped Incident query with selectRaw replacing 6 separate model queries for dashboard counts"
  - "Activity feed queries only log_name='incident' -- old legacy log names excluded until Phase 27 migration"
  - "Enforcer allowed_roles filtered in PHP (not SQL JSON_CONTAINS) for SQLite test compatibility"
  - "counts_by_type returned as Record<number, number> for flexible frontend Chart.js dataset mapping"

patterns-established:
  - "summaryCardColorClasses: Static map of 12 Tailwind color pairs (bg + icon) for dashboard cards"
  - "chartColorMap: Static map of 12 hex colors for Chart.js datasets derived from category color"
  - "getTypeCounts: Grouped query pattern returning array of per-type objects plus Total row"

requirements-completed: [SVC-01]

duration: 9min
completed: 2026-03-18
---

# Phase 26 Plan 01: Dashboard Analytics Summary

**Dashboard fully rewritten to query unified Incident model with dynamic type counts, stacked trend charts, and enforcer-allowed-types filtering**

## Performance

- **Duration:** 9 min
- **Started:** 2026-03-18T16:17:56Z
- **Completed:** 2026-03-18T16:27:21Z
- **Tasks:** 2
- **Files modified:** 18

## Accomplishments
- DashboardService completely rewritten -- zero references to CctvRequest, Violation, Apprehension, etc.
- All dashboard queries use single unified `incidents` table with `groupBy('incident_type_id')`
- Category and Incident Type filter dropdowns added to dashboard filter bar
- MonthlyTrendChart stacked bar chart and IncidentsByTypeChart horizontal bar chart replace 4 old module-specific charts
- Enforcer dashboard dynamically shows only types where enforcer role is in allowed_roles
- 10 new Pest tests covering dynamic type counts, filters, charts, activity feed, and enforcer isolation
- Old chart components deleted: ResultBreakdownChart, TopCaseTypesChart, ViolationsByTypeChart, MonthlyRequestsChart

## Task Commits

Each task was committed atomically:

1. **Task 1: Rewrite DashboardService and DashboardController backend** - `6f94312` (feat)
2. **Task 2: Rewrite dashboard frontend Vue components and TypeScript types** - `59698e5` (feat)

## Files Created/Modified
- `app/Services/DashboardService.php` - Fully rewritten to query unified Incident model
- `app/Http/Controllers/DashboardController.php` - Rewritten with dynamic type props and new filters
- `app/Models/Barangay.php` - Added incidents() HasMany relationship
- `app/Models/Operator.php` - Added incidents() HasMany relationship
- `resources/js/types/dashboard.ts` - New TypeCount, MonthlyTrendData, ChartDataPoint interfaces
- `resources/js/pages/Dashboard.vue` - Uses new chart components and dynamic props
- `resources/js/pages/EnforcerDashboard.vue` - Fully dynamic with DynamicIcon and typeCounts
- `resources/js/components/dashboard/SummaryCards.vue` - DynamicIcon with summaryCardColorClasses
- `resources/js/components/dashboard/DashboardFilters.vue` - Category and Type filter dropdowns added
- `resources/js/components/dashboard/MonthlyTrendChart.vue` - New stacked bar chart component
- `resources/js/components/dashboard/IncidentsByTypeChart.vue` - New horizontal bar chart component
- `resources/js/components/dashboard/ActivityFeed.vue` - Dynamic type_name/type_color from backend
- `resources/js/components/dashboard/BarangayTable.vue` - Total and type_breakdown columns
- `resources/js/components/dashboard/OperatorTable.vue` - Simplified to total and last_active
- `tests/Feature/DynamicIncident/DynamicDashboardTest.php` - 10 tests for SVC-01
- `tests/Feature/DashboardTest.php` - Updated for new prop shapes
- `tests/Feature/DashboardTicketTest.php` - Updated for Incident model tickets

## Decisions Made
- Single grouped Incident query with selectRaw replacing 6 separate model queries -- eliminates N+1 pattern
- Activity feed queries only log_name='incident' -- old legacy activity entries excluded until Phase 27 migration
- Enforcer allowed_roles filtered in PHP rather than SQL JSON_CONTAINS for SQLite test compatibility
- counts_by_type returned as Record<number, number> (object) for flexible frontend Chart.js dataset mapping

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness
- Dashboard analytics complete, ready for Phase 26-02 (report exports)
- DashboardService provides the query pattern that ReportService will follow
- summaryCardColorClasses and chartColorMap patterns established for reuse in report cards

## Self-Check: PASSED

- All 4 created files exist
- All 4 deleted chart components confirmed removed
- Both task commits (6f94312, 59698e5) found in git log
- 10/10 DynamicDashboardTest tests pass
- 19/19 DashboardTest tests pass
- npm run build exits 0

---
*Phase: 26-service-layer-adaptation*
*Completed: 2026-03-18*
