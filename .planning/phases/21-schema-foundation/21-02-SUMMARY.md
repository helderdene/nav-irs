---
phase: 21-schema-foundation
plan: 02
subsystem: database
tags: [eloquent, seeder, pest-testing, field-schema, json-cast, document-number, morph-map]

# Dependency graph
requires:
  - phase: 21-01
    provides: IncidentCategory, IncidentType, Incident models, FieldSchemaValidator, DocumentNumberService.generateForType()
provides:
  - IncidentTypeSeeder with 3 categories and 7 incident types including complete field_schema definitions
  - Updated DatabaseSeeder calling IncidentTypeSeeder
  - Comprehensive test suite (62 tests, 102 assertions) covering all Phase 21 artifacts
affects: [22-category-type-admin, 23-custom-field-builder, 24-dynamic-incident-form, 25-dynamic-listing-navigation, 26-service-layer-adaptation, 27-data-migration-cleanup]

# Tech tracking
tech-stack:
  added: []
  patterns: [firstOrCreate-idempotent-seeding, model-constant-reference-in-seeder, shared-field-extraction-in-seeder]

key-files:
  created:
    - database/seeders/IncidentTypeSeeder.php
    - tests/Feature/Models/IncidentCategoryTest.php
    - tests/Feature/Models/IncidentTypeTest.php
    - tests/Feature/Models/IncidentModelTest.php
    - tests/Unit/FieldSchemaValidatorTest.php
    - tests/Feature/Seeders/IncidentTypeSeederTest.php
  modified:
    - database/seeders/DatabaseSeeder.php
    - tests/Unit/DocumentNumberServiceTest.php

key-decisions:
  - "Used firstOrCreate for both categories and types to ensure idempotent seeding"
  - "Referenced Violation::VIOLATION_TYPES, Violation::VEHICLE_TYPES, CctvRequest::CASE_TYPES directly in seeder instead of hardcoding values"
  - "Extracted shared violation_type, vehicle_type, plate_number field definitions into variables for DRY reuse across violation and apprehension types"

patterns-established:
  - "Idempotent seeder pattern: firstOrCreate on slug for types, firstOrCreate on name for categories"
  - "Field_schema test validation pattern: run FieldSchemaValidator.isValid() on all seeded types"
  - "Model test pattern: factory creation, relationship assertions, cast verification, scope testing, soft delete checks"

requirements-completed: [MIG-04]

# Metrics
duration: 7min
completed: 2026-03-18
---

# Phase 21 Plan 02: IncidentTypeSeeder and Comprehensive Tests Summary

**Idempotent seeder creating 3 categories + 7 incident types with validated field_schema definitions, plus 62-test suite covering all Phase 21 models, validator, seeder, and doc number extension**

## Performance

- **Duration:** 7 min
- **Started:** 2026-03-18T07:20:40Z
- **Completed:** 2026-03-18T07:27:55Z
- **Tasks:** 2
- **Files modified:** 8

## Accomplishments
- Created IncidentTypeSeeder with 3 categories (Traffic Enforcement, Environmental, Services) and 7 incident types with complete field_schema definitions matching existing hardcoded models
- Built 62 tests across 6 test files covering all Phase 21 artifacts: 3 model tests, validator unit tests, seeder integration tests, and document number service extension tests
- All seeded field_schemas pass FieldSchemaValidator validation, confirming the format can express all 7 existing types
- Both violation types correctly share the 'violation' doc_number_module for counter sharing

## Task Commits

Each task was committed atomically:

1. **Task 1: Create IncidentTypeSeeder and update DatabaseSeeder** - `bd5598f` (feat)
2. **Task 2: Write comprehensive tests for all Phase 21 artifacts** - `80ab77d` (test)

## Files Created/Modified
- `database/seeders/IncidentTypeSeeder.php` - Seeds 3 categories + 7 types with complete field_schema; uses firstOrCreate for idempotency; references model constants for options
- `database/seeders/DatabaseSeeder.php` - Added IncidentTypeSeeder call between AdminUserSeeder and DemoDataSeeder
- `tests/Feature/Models/IncidentCategoryTest.php` - 5 tests: factory, hasMany, soft deletes, unique name, scopeOrdered
- `tests/Feature/Models/IncidentTypeTest.php` - 11 tests: factory, slug auto-gen/explicit, belongsTo, hasMany, casts (field_schema/allowed_roles/is_active), scopeActive, inactive state, soft deletes
- `tests/Feature/Models/IncidentModelTest.php` - 11 tests: factory, belongsTo x4, morphMany tickets, custom_fields/date casts, soft deletes, photos media collection, category HasOneThrough accessor
- `tests/Unit/FieldSchemaValidatorTest.php` - 15 tests: valid text/select/combobox/photo schemas, missing keys x5, invalid type, duplicate keys, select without options, combobox without allow_custom, isValid, empty schema
- `tests/Feature/Seeders/IncidentTypeSeederTest.php` - 8 tests: 3 categories, 7 types, field_schema counts, shared violation module, valid schemas, violation_type options count, idempotency
- `tests/Unit/DocumentNumberServiceTest.php` - 4 new tests: generateForType with module/suffix, slug fallback, empty suffix fallback, shared module counter increment

## Decisions Made
- Used firstOrCreate with slug as the unique key for IncidentType to ensure idempotent seeding without failing on re-runs
- Referenced Violation::VIOLATION_TYPES (21 items), Violation::VEHICLE_TYPES (12 items), and CctvRequest::CASE_TYPES (19 items) directly rather than hardcoding option arrays, ensuring seeded values always match existing constants
- Used CarbonInterface instead of Carbon class for date cast assertion in tests, as Laravel 12 returns CarbonImmutable from date casts

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed date cast test assertion for CarbonImmutable**
- **Found during:** Task 2 (IncidentModelTest)
- **Issue:** Test expected `Illuminate\Support\Carbon` but Laravel 12's date cast returns `Carbon\CarbonImmutable`
- **Fix:** Changed assertion to use `Carbon\CarbonInterface` which both Carbon and CarbonImmutable implement
- **Files modified:** tests/Feature/Models/IncidentModelTest.php
- **Verification:** Test passes, assertion correctly validates date cast behavior
- **Committed in:** 80ab77d (Task 2 commit)

---

**Total deviations:** 1 auto-fixed (1 bug)
**Impact on plan:** Minor test assertion fix for Laravel 12 Carbon behavior. No scope creep.

## Issues Encountered
- Pre-existing AuditLogTest failures (2 tests) due to morph map returning aliases instead of FQCNs -- unrelated to Phase 21 changes, existed before morph map entries were added

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness
- Phase 21 complete: all 3 models, migrations, factories, validator, seeder, and doc number extension are implemented and tested
- 62 tests (102 assertions) provide comprehensive coverage for all Phase 21 artifacts
- Ready for Phase 22 (Category/Type Admin CRUD API and management UI)

## Self-Check: PASSED

- All 8 created/modified files verified present on disk
- Commit bd5598f (Task 1) verified in git log
- Commit 80ab77d (Task 2) verified in git log

---
*Phase: 21-schema-foundation*
*Completed: 2026-03-18*
