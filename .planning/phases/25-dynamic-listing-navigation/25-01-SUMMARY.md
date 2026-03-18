---
phase: 25-dynamic-listing-navigation
plan: 01
subsystem: api
tags: [laravel, inertia, eloquent, json-search, route-model-binding, shared-props]

# Dependency graph
requires:
  - phase: 21-schema-foundation
    provides: Incident, IncidentType, IncidentCategory models with JSON custom_fields and field_schema
  - phase: 24-dynamic-incident-form
    provides: StoreDynamicIncident endpoint, dynamic validation from field_schema
provides:
  - IncidentListingController with index(), show(), destroy() actions
  - ListIncidentsRequest for filter/sort parameter validation
  - Incident::scopeFiltered() query scope for date, barangay, operator, JSON text search
  - sidebarCategories shared Inertia prop (role-filtered categories with nested types)
  - incidentCounts shared Inertia prop (incident count per type_id)
  - Slug-based routes for dynamic incident listing
affects: [25-02-frontend-listing, 26-service-integration, 27-data-migration]

# Tech tracking
tech-stack:
  added: []
  patterns: [slug-based-route-model-binding, json-text-search-via-cast, role-filtered-shared-props]

key-files:
  created:
    - app/Http/Controllers/IncidentListingController.php
    - app/Http/Requests/Incident/ListIncidentsRequest.php
    - resources/js/pages/incidents/TypeIndex.vue
    - tests/Feature/DynamicIncident/IncidentListingTest.php
    - tests/Feature/DynamicIncident/SidebarNavigationTest.php
  modified:
    - app/Models/Incident.php
    - app/Http/Middleware/HandleInertiaRequests.php
    - routes/web.php

key-decisions:
  - "CAST(custom_fields AS CHAR) LIKE for JSON text search -- acceptable at 14-operator scale"
  - "15 items per page default (per CONTEXT.md pagination spec)"
  - "role:admin middleware on DELETE route instead of inline check -- consistent with existing patterns"

patterns-established:
  - "scopeFiltered on Incident model: reusable query scope for listing filters with JSON search"
  - "sidebarCategories shared prop: role-filtered categories with nested active types via HandleInertiaRequests"
  - "Slug-based route model binding: {incidentType:slug} for human-readable URLs"

requirements-completed: [LIST-01, LIST-02, LIST-03]

# Metrics
duration: 6min
completed: 2026-03-18
---

# Phase 25 Plan 01: Dynamic Incident Listing Backend Summary

**IncidentListingController with slug-based routing, filtered scope with JSON text search, and role-filtered sidebar shared props via HandleInertiaRequests**

## Performance

- **Duration:** 6 min
- **Started:** 2026-03-18T14:01:17Z
- **Completed:** 2026-03-18T14:07:17Z
- **Tasks:** 1 (TDD: RED + GREEN)
- **Files modified:** 8

## Accomplishments
- IncidentListingController serves paginated incident data with dynamic displayFields derived from field_schema
- Incident::scopeFiltered() handles 5 filter types including JSON substring search via CAST
- HandleInertiaRequests shares sidebarCategories (role-filtered, category-ordered) and incidentCounts
- Routes use slug-based route model binding with no conflict against /incidents/create
- Old 6 module listing routes removed (violations, accidents, apprehensions, waste-disposals, electrical-incidents, cctv-requests)
- 21 Pest tests covering listing, filtering, sorting, auth, delete, show, sidebar props

## Task Commits

Each task was committed atomically:

1. **Task 1 (RED): Failing tests** - `0efe6be` (test)
2. **Task 1 (GREEN): Implementation** - `c41fe1b` (feat)

_TDD task with RED-GREEN commits._

## Files Created/Modified
- `app/Http/Controllers/IncidentListingController.php` - index(), show(), destroy() with role-based authorization
- `app/Http/Requests/Incident/ListIncidentsRequest.php` - Filter/sort parameter validation
- `app/Models/Incident.php` - Added scopeFiltered() query scope
- `app/Http/Middleware/HandleInertiaRequests.php` - Added sidebarCategories and incidentCounts shared props
- `routes/web.php` - Added incident listing routes, removed old module listing routes
- `resources/js/pages/incidents/TypeIndex.vue` - Stub page for Inertia testing (full implementation in 25-02)
- `tests/Feature/DynamicIncident/IncidentListingTest.php` - 15 tests for listing, filters, sort, auth, delete, show
- `tests/Feature/DynamicIncident/SidebarNavigationTest.php` - 6 tests for sidebar shared props

## Decisions Made
- Used `CAST(custom_fields AS CHAR) LIKE ?` for JSON text search instead of JSON_UNQUOTE -- matches all custom field values including keys, acceptable at 14-operator scale
- Set 15 items per page default (per CONTEXT.md pagination defaults)
- Applied `role:admin` middleware on DELETE route for consistency with existing admin-only delete routes
- Created stub TypeIndex.vue to satisfy Inertia testing page existence check (full implementation deferred to Plan 25-02)

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 3 - Blocking] Created stub TypeIndex.vue page**
- **Found during:** Task 1 GREEN phase
- **Issue:** Inertia testing framework requires the Vue page component file to exist, test failed with "Inertia page component file [incidents/TypeIndex] does not exist"
- **Fix:** Created minimal stub `resources/js/pages/incidents/TypeIndex.vue` with props definition
- **Files modified:** resources/js/pages/incidents/TypeIndex.vue
- **Verification:** All 15 listing tests pass
- **Committed in:** c41fe1b (part of GREEN commit)

---

**Total deviations:** 1 auto-fixed (1 blocking)
**Impact on plan:** Stub page is a minimal placeholder required for test infrastructure. No scope creep. Full frontend implementation is Plan 25-02.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Backend API complete and tested, ready for frontend implementation in Plan 25-02
- TypeIndex.vue stub needs full implementation with DataTable, FilterBar, view modal
- AppSidebarLayout.vue needs dynamic section rendering from sidebarCategories shared prop

## Self-Check: PASSED

All created files verified present. All commit hashes verified in git log.

---
*Phase: 25-dynamic-listing-navigation*
*Completed: 2026-03-18*
