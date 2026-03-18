---
phase: 21-schema-foundation
plan: 01
subsystem: database
tags: [eloquent, migrations, json-cast, morph-map, field-schema, spatie-media, activity-log]

# Dependency graph
requires:
  - phase: none
    provides: first phase of v3.0
provides:
  - IncidentCategory, IncidentType, Incident models with migrations
  - FieldSchemaValidator service for field_schema JSON validation
  - DocumentNumberService.generateForType() extension
  - IncidentCategoryFactory, IncidentTypeFactory, IncidentFactory
  - Morph map entries for incident_category, incident_type, incident
affects: [22-category-type-admin, 23-custom-field-builder, 24-dynamic-incident-form, 25-dynamic-listing-navigation, 26-service-layer-adaptation, 27-data-migration-cleanup]

# Tech tracking
tech-stack:
  added: []
  patterns: [json-cast-for-custom-fields, field-schema-validation, slug-auto-generation, single-photos-media-collection-with-slot-tagging]

key-files:
  created:
    - database/migrations/2026_03_18_151215_create_incident_categories_table.php
    - database/migrations/2026_03_18_151218_create_incident_types_table.php
    - database/migrations/2026_03_18_151220_create_incidents_table.php
    - app/Models/IncidentCategory.php
    - app/Models/IncidentType.php
    - app/Models/Incident.php
    - app/Services/FieldSchemaValidator.php
    - database/factories/IncidentCategoryFactory.php
    - database/factories/IncidentTypeFactory.php
    - database/factories/IncidentFactory.php
  modified:
    - app/Providers/AppServiceProvider.php
    - app/Services/DocumentNumberService.php

key-decisions:
  - "Single 'photos' media collection with slot custom property instead of per-type collections"
  - "FieldSchemaValidator as standalone service class with validate() and isValid() methods"
  - "HasOneThrough relationship on Incident for category() convenience accessor"

patterns-established:
  - "JSON custom_fields column on Incident for type-specific data storage"
  - "IncidentType.field_schema defines form fields as flat JSON array with 8 supported types"
  - "Slug auto-generated from name on IncidentType creating event"
  - "DocumentNumberService.generateForType() delegates to existing generate() with type config"

requirements-completed: [MIG-04]

# Metrics
duration: 3min
completed: 2026-03-18
---

# Phase 21 Plan 01: Schema Foundation - Data Models Summary

**Three migrations, three models with full relationships/traits, FieldSchemaValidator service, DocumentNumberService extension, three factories, and morph map registration for dynamic incident types**

## Performance

- **Duration:** 3 min
- **Started:** 2026-03-18T07:12:02Z
- **Completed:** 2026-03-18T07:15:56Z
- **Tasks:** 2
- **Files modified:** 12

## Accomplishments
- Created incident_categories, incident_types, incidents tables with proper FK constraints, indexes, and soft deletes
- Built IncidentCategory, IncidentType, Incident models with relationships (HasMany, BelongsTo, MorphMany, HasOneThrough), casts, scopes, activity logging, and media handling
- Implemented FieldSchemaValidator validating required keys, valid types, unique keys, select/combobox options, and allow_custom for combobox
- Extended DocumentNumberService with generateForType(IncidentType) method using type's configured module/suffix with slug-based fallbacks

## Task Commits

Each task was committed atomically:

1. **Task 1: Create migrations, models, and morph map registration** - `b58408d` (feat)
2. **Task 2: Create factories, FieldSchemaValidator, and DocumentNumberService extension** - `a1acefd` (feat)

## Files Created/Modified
- `database/migrations/2026_03_18_151215_create_incident_categories_table.php` - Categories table with name, icon, color, sort_order, soft deletes
- `database/migrations/2026_03_18_151218_create_incident_types_table.php` - Types table with field_schema JSON, allowed_roles JSON, FK to categories, indexes
- `database/migrations/2026_03_18_151220_create_incidents_table.php` - Incidents table with FK to types, doc_number unique, custom_fields JSON, FK to barangays/operators/users
- `app/Models/IncidentCategory.php` - Category model with HasFactory, SoftDeletes, HasMany IncidentType, ordered scopes
- `app/Models/IncidentType.php` - Type model with JSON casts, slug auto-generation, BelongsTo Category, HasMany Incident, active/ordered scopes
- `app/Models/Incident.php` - Unified incident model with HasMedia, LogsActivity, BelongsTo (IncidentType, Barangay, Operator, User), MorphMany Ticket, HasOneThrough Category
- `app/Services/FieldSchemaValidator.php` - Validates field_schema JSON structure with 8 supported types
- `app/Services/DocumentNumberService.php` - Added generateForType(IncidentType) method with import
- `database/factories/IncidentCategoryFactory.php` - Factory with icon/color/sort_order faker values
- `database/factories/IncidentTypeFactory.php` - Factory with field_schema, allowed_roles, inactive state method
- `database/factories/IncidentFactory.php` - Factory with incident_type_id, doc_number, date/time, custom_fields
- `app/Providers/AppServiceProvider.php` - Added incident_category, incident_type, incident to enforceMorphMap

## Decisions Made
- Used standalone FieldSchemaValidator service class rather than FormRequest-based validation, for reuse across seeder validation, admin API, and future CLI tools
- Implemented HasOneThrough on Incident for category() relationship to enable eager loading of category through incident type
- Single 'photos' media collection on Incident model -- photo slots differentiated by field_schema key and custom property on media items

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered
None

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness
- All 3 models, migrations, and factories are ready for Plan 02 (IncidentTypeSeeder + tests)
- FieldSchemaValidator is ready to validate the 7 existing type field_schema definitions in the seeder
- DocumentNumberService.generateForType() is ready for testing in Plan 02

## Self-Check: PASSED

- All 11 created files verified present on disk
- Commit b58408d (Task 1) verified in git log
- Commit a1acefd (Task 2) verified in git log

---
*Phase: 21-schema-foundation*
*Completed: 2026-03-18*
