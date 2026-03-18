---
phase: 26-service-layer-adaptation
plan: 02
subsystem: reports
tags: [maatwebsite-excel, dompdf, field_schema, dynamic-export, blade]

requires:
  - phase: 21-data-model-foundation
    provides: Incident model with custom_fields JSON, IncidentType with field_schema
  - phase: 25-dynamic-listing-navigation
    provides: scopeFiltered on Incident model, dynamic sidebar categories

provides:
  - DynamicIncidentReportExport class replacing 7 module-specific exports
  - Single parameterized report route for any incident type
  - Dynamic report cards on frontend from incidentTypes prop
  - Rewritten ReportService querying unified Incident model
  - Dynamic Blade PDF template for any incident type

affects: [27-data-migration-cleanup]

tech-stack:
  added: []
  patterns: [field_schema-driven export headers, parameterized route model binding for exports]

key-files:
  created:
    - app/Exports/Reports/DynamicIncidentReportExport.php
    - resources/views/reports/dynamic-incident.blade.php
    - tests/Feature/DynamicIncident/DynamicReportExportTest.php
  modified:
    - app/Services/ReportService.php
    - app/Http/Controllers/ReportController.php
    - app/Exports/Reports/MonthlyAccommodationReportExport.php
    - app/Exports/Reports/AnnualSummaryReportExport.php
    - resources/views/reports/monthly-accommodation.blade.php
    - resources/views/reports/annual-summary.blade.php
    - resources/js/pages/modules/reports/Index.vue
    - resources/js/components/ReportCard.vue
    - routes/web.php
    - tests/Feature/ReportExportTest.php
    - tests/Feature/ReportPageTest.php

key-decisions:
  - "field_schema drives both Excel headings and PDF table columns dynamically"
  - "formatFieldValue handles checkbox->Yes/No, date->m/d/Y, default->string for export formatting"
  - "DB-agnostic monthExpression kept for SQLite test compatibility"

patterns-established:
  - "DynamicIncidentReportExport: single export class parameterized by IncidentType for any type"
  - "reports/{incidentType:slug}/export: route model binding pattern for per-type exports"

requirements-completed: [SVC-02]

duration: 6min
completed: 2026-03-18
---

# Phase 26 Plan 02: Dynamic Report Exports Summary

**Single DynamicIncidentReportExport class replaces 7 module-specific exports using field_schema for dynamic headers, with parameterized route and dynamic frontend cards**

## Performance

- **Duration:** 6 min
- **Started:** 2026-03-18T16:17:55Z
- **Completed:** 2026-03-18T16:24:38Z
- **Tasks:** 2
- **Files modified:** 24

## Accomplishments
- Replaced all 7 module-specific report export classes with single DynamicIncidentReportExport that reads field_schema
- Deleted 12 old export files (7 plain exports + 5 styled report exports)
- Rewrote ReportService to query unified Incident model instead of 6 separate legacy models
- Created generic Blade PDF template that works for any incident type with dynamic columns
- Updated frontend to render one report card per active incident type from database

## Task Commits

Each task was committed atomically:

1. **Task 1: Create dynamic export classes and rewrite backend** - `56abe23` (feat)
2. **Task 2: Update reports frontend for dynamic type cards** - `9583f2b` (feat)

## Files Created/Modified
- `app/Exports/Reports/DynamicIncidentReportExport.php` - Single export class replacing 7 module-specific exports
- `app/Services/ReportService.php` - Rewritten to query unified Incident model and IncidentType
- `app/Http/Controllers/ReportController.php` - Rewritten with single parameterized export method
- `app/Exports/Reports/MonthlyAccommodationReportExport.php` - Updated for dynamic type labels
- `app/Exports/Reports/AnnualSummaryReportExport.php` - Updated for dynamic type headings
- `resources/views/reports/dynamic-incident.blade.php` - Generic PDF template for any incident type
- `resources/views/reports/monthly-accommodation.blade.php` - Dynamic type labels from database
- `resources/views/reports/annual-summary.blade.php` - Dynamic type columns from database
- `resources/js/pages/modules/reports/Index.vue` - Dynamic type cards from incidentTypes prop
- `resources/js/components/ReportCard.vue` - Removed caseType/violationType filters
- `routes/web.php` - Single parameterized route replaces 5 module-specific routes
- `tests/Feature/DynamicIncident/DynamicReportExportTest.php` - 8 tests for dynamic exports
- `tests/Feature/ReportExportTest.php` - Updated for new parameterized routes
- `tests/Feature/ReportPageTest.php` - Updated to assert incidentTypes prop
- 12 deleted export files (AccidentExport, ApprehensionExport, CctvRequestExport, etc.)

## Decisions Made
- field_schema drives both Excel headings and PDF table columns dynamically, filtering out 'photo' type fields
- formatFieldValue handles checkbox to Yes/No, date to m/d/Y, default to string for export formatting
- DB-agnostic monthExpression kept in ReportService for SQLite test compatibility
- ReportCard simplified to only dateRange, barangay, monthYear, year filter types (caseType/violationType removed)

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Report exports work for any dynamically-created incident type
- Monthly and annual aggregate reports query unified Incident model
- Ready for Phase 26-03 (dashboard service adaptation)

## Self-Check: PASSED

All created files exist. All deleted files confirmed removed. Both task commits verified in git log.

---
*Phase: 26-service-layer-adaptation*
*Completed: 2026-03-18*
