---
phase: 24-dynamic-incident-form
plan: 01
subsystem: api
tags: [laravel, form-request, dynamic-validation, field-schema, spatie-media, tickets]

# Dependency graph
requires:
  - phase: 23-custom-field-builder
    provides: IncidentType field_schema JSON format, FieldSchemaValidator service
  - phase: 21-unified-incident-model
    provides: Incident model with custom_fields JSON, IncidentType/IncidentCategory models, DocumentNumberService.generateForType()
provides:
  - DynamicIncidentService for storing incidents to unified Incident model
  - StoreDynamicIncidentRequest with runtime validation from field_schema
  - POST /incidents/dynamic endpoint
  - GET /incidents/create now returns categories prop with nested active types filtered by role
  - create-dynamic-incident gate for role-based access
affects: [24-dynamic-incident-form-plan-02, 25-data-migration, 27-cutover]

# Tech tracking
tech-stack:
  added: []
  patterns: [dynamic-validation-from-json-schema, match-expression-rule-builder]

key-files:
  created:
    - app/Services/DynamicIncidentService.php
    - app/Http/Requests/Incident/StoreDynamicIncidentRequest.php
    - tests/Feature/DynamicIncident/StoreDynamicIncidentTest.php
  modified:
    - app/Http/Controllers/IncidentController.php
    - app/Providers/AppServiceProvider.php
    - routes/web.php

key-decisions:
  - "Dynamic validation built from field_schema match expression mapping 8 field types to Laravel rules"
  - "Photos keyed as photos.{field_key} in validation, stored via Spatie MediaLibrary with slot custom property"
  - "Authorization via FormRequest authorize() checking IncidentType.allowed_roles intersection with user roles"

patterns-established:
  - "buildCustomFieldRules(): match expression maps field_schema types to Laravel validation rule arrays"
  - "Photo fields use 'photos.{key}' validation key separate from 'custom_fields.{key}' for non-photo fields"

requirements-completed: [FORM-02, FORM-04]

# Metrics
duration: 5min
completed: 2026-03-18
---

# Phase 24 Plan 01: Dynamic Incident Backend API Summary

**Dynamic validation from field_schema JSON, unified Incident storage with photos/tickets, and role-filtered categories endpoint**

## Performance

- **Duration:** 5 min
- **Started:** 2026-03-18T12:08:04Z
- **Completed:** 2026-03-18T12:13:19Z
- **Tasks:** 1 (TDD: RED + GREEN)
- **Files modified:** 6

## Accomplishments
- StoreDynamicIncidentRequest generates Laravel validation rules at runtime from IncidentType field_schema, supporting 8 field types (text, textarea, number, select, combobox, date, checkbox, photo)
- DynamicIncidentService stores incidents to unified Incident model with custom_fields JSON, Spatie MediaLibrary photos with slot metadata, and optional ticket creation
- IncidentController.create() now returns categories prop with nested active types filtered by user role
- 14 Pest tests covering creation, validation, photos, tickets, doc number generation, role enforcement, checkbox, and combobox variants

## Task Commits

Each task was committed atomically:

1. **Task 1 (RED): Failing tests** - `89ad0e6` (test)
2. **Task 1 (GREEN): Implementation** - `78852ef` (feat)

**Plan metadata:** pending (docs: complete plan)

_Note: TDD task with RED + GREEN commits_

## Files Created/Modified
- `app/Services/DynamicIncidentService.php` - Stores dynamic incidents with photos, tickets, and server-side doc numbers
- `app/Http/Requests/Incident/StoreDynamicIncidentRequest.php` - Runtime validation rule generation from field_schema
- `app/Http/Controllers/IncidentController.php` - Added storeDynamic() and categories in create()
- `app/Providers/AppServiceProvider.php` - Added create-dynamic-incident gate
- `routes/web.php` - Added POST /incidents/dynamic route
- `tests/Feature/DynamicIncident/StoreDynamicIncidentTest.php` - 14 test cases for dynamic incident API

## Decisions Made
- Dynamic validation uses match expression mapping 8 field types to Laravel rule arrays -- extensible for new field types
- Photos validated as `photos.{field_key}` separate from `custom_fields.{field_key}` to keep UploadedFile handling clean
- Authorization handled in FormRequest.authorize() via IncidentType.allowed_roles intersection (not gate), since the gate is defined for external use
- Doc number generation uses existing DocumentNumberService.generateForType() -- no frontend-supplied doc numbers accepted

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered
None

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Backend API fully functional for Plan 02 (frontend dynamic form)
- POST /incidents/dynamic accepts dynamic submissions
- GET /incidents/create returns categories with nested types filtered by role
- All backward-compatible: existing incident form + routes unchanged

---
*Phase: 24-dynamic-incident-form*
*Completed: 2026-03-18*
