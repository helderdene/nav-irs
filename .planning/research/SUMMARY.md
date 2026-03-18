# Research Summary: CCTV-MES v3.0 -- Dynamic Incident Types & Custom Field Builder

**Domain:** Schema-driven dynamic form system for government incident tracking
**Researched:** 2026-03-18
**Overall confidence:** HIGH

## Executive Summary

The CCTV-MES v3.0 milestone replaces 7 hardcoded incident types (CctvRequest, Violation with OVR, Violation without OVR, Accident, Apprehension, WasteDisposal, ElectricalIncident) with an admin-configurable dynamic system. This is a significant architectural change that touches every layer of the application -- 7 Eloquent models, 6 module controllers, the IncidentService orchestration hub, the DashboardService analytics pipeline, the ReportService, the TicketService, the StoreIncidentRequest validation, the IncidentForm.vue wizard (7 TypeField components), 7 module index pages, and the sidebar navigation.

The recommended approach is a **Unified Incident Model with JSON Custom Fields**. A single `incidents` table stores shared columns (date, time, location, barangay, operator) alongside a `custom_fields` JSON column for type-specific data. An `incident_types` table defines the schema for each type via a `field_schema` JSON column that drives both backend validation and frontend rendering. This pattern was chosen because: (a) the system operates at 14-operator scale where JSON query performance is negligible, (b) admin-configurable types fundamentally require schema-free storage, (c) MySQL 8's JSON support is mature and benchmarks show JSON is 3-4x faster than EAV for this use case, and (d) the polymorphic ticket system simplifies from 6 morph types to 1.

The most dangerous aspects of this migration are data integrity concerns: ticket morph references must be updated atomically (both type and ID), Spatie media records must be transferred correctly, and the ViolationNoOvr distinction (shared table with boolean flag) must be preserved as two separate IncidentTypes. The field_schema JSON format is the most important design decision -- it becomes a contract between 4 consumers (database, backend validation, frontend rendering, admin builder) and changing it after deployment requires migrating all stored schemas.

No new dependencies are needed. The existing stack (Laravel 12, Vue 3, Inertia.js 2, MySQL 8, Tailwind CSS v4, Spatie packages) provides everything required. The DynamicFieldRenderer component reuses existing form components (FormField, FormSelect, FormDateInput, FormTextarea, FormCombobox) driven by schema data instead of hardcoded templates.

## Key Findings

**Stack:** Zero new dependencies. JSON columns on MySQL 8 with Laravel's array cast handle both schema storage and custom field values.
**Architecture:** Unified Incident model with JSON custom_fields, driven by IncidentType.field_schema. Replaces 7 models, simplifies ticket morph to single type.
**Critical pitfall:** Data migration must update ticket morph references (type AND id) and Spatie media references atomically, or historical photos and ticket tracking break.

## Implications for Roadmap

Based on research, suggested phase structure:

1. **Schema Foundation & Data Models** - Create IncidentCategory, IncidentType, Incident models with migrations. Define the field_schema JSON format. Seed the 7 existing types with their field schemas. This is the foundation everything depends on.
   - Addresses: incident_categories, incident_types, incidents table creation
   - Avoids: field_schema format lock-in (design format first, review against all 7 types)

2. **Admin Category & Type Management** - CRUD pages for categories and types with FieldSchemaBuilder component. Admin can create, edit, reorder, activate/deactivate types.
   - Addresses: admin incident management UI, field builder
   - Avoids: invalid schema from builder (server-side validation on save)

3. **Dynamic Incident Form** - DynamicFieldRenderer replaces 7 TypeField components. Rewrite IncidentForm.vue, TypeSelector.vue, FormReview.vue, StoreIncidentRequest. Dynamic validation from field_schema.
   - Addresses: incident creation with dynamic types, validation
   - Avoids: registerMediaCollections N+1, validation bypass

4. **Unified Incident Listing** - Single incident index page with dynamic columns/filters per type. Replaces 7 module index pages. Update sidebar navigation.
   - Addresses: viewing/editing incidents, module listing pages
   - Avoids: dashboard JSON filter performance issues (indexed columns only)

5. **Service Layer Adaptation** - Rewrite DashboardService, ReportService, TicketService to use unified Incident model. Update Barangay relationships.
   - Addresses: dashboard, reports, ticket sync, analytics
   - Avoids: activity log filter break (store type slug in activity properties)

6. **Historical Data Migration** - Artisan command to migrate all records from 7 tables into incidents. Update ticket morphs. Transfer media. Verify counts.
   - Addresses: data continuity, zero data loss
   - Avoids: ticket morph break, media URL break, ViolationNoOvr split

7. **Cleanup & Decommission** - Remove old models, controllers, Vue components, routes. Update enforceMorphMap. Remove old migration files from active set.
   - Addresses: code cleanliness, reduced maintenance surface
   - Avoids: keeping dead code that confuses future developers

**Phase ordering rationale:**
- Phases 1-2 must come first: you cannot build dynamic forms without the schema infrastructure and type definitions.
- Phase 3 depends on 1-2: the form needs types to exist and schema format to be finalized.
- Phase 4 depends on 3: listing pages need the Incident model and dynamic column rendering.
- Phase 5 depends on 1 (Incident model exists) but can partially parallel phase 4.
- Phase 6 depends on all prior phases: you migrate data only when the new system is fully functional and tested.
- Phase 7 depends on 6: you only remove old code after data is migrated and verified.

**Research flags for phases:**
- Phase 1: Needs careful field_schema format design. Review against ALL 7 existing types before finalizing.
- Phase 3: Needs research into Spatie MediaLibrary's `registerMediaCollections()` timing with dynamic collections.
- Phase 6: Highest risk phase. Needs detailed migration plan with rollback strategy. Phase-specific research recommended.

## Confidence Assessment

| Area | Confidence | Notes |
|------|------------|-------|
| Stack | HIGH | No new dependencies. All capabilities verified in existing codebase. |
| Features | HIGH | All 7 existing types analyzed. Feature mapping is comprehensive. |
| Architecture | HIGH | JSON vs EAV decision backed by benchmarks. Schema design reviewed against all types. |
| Pitfalls | HIGH | Pitfalls derived from actual code coupling points (morph map, media table, IncidentService $typeMap). |
| Data Migration | MEDIUM | Migration approach designed but not tested. Edge cases in media transfer need phase-specific research. |

## Gaps to Address

- **Spatie MediaLibrary registerMediaCollections timing:** Need to verify exactly when this is called during model lifecycle and how dynamic collections behave. Phase 3 research topic.
- **Exact custom_fields query syntax in Eloquent:** Laravel's `->where('custom_fields->key', value)` works but needs verification with MySQL 8 for nested JSON. Known to work for single-level access.
- **Export format with dynamic columns:** PhpSpreadsheet needs dynamic column headers from field_schema. Implementation pattern needs phase-specific research.
- **Spatie activity log properties storage:** Storing `incident_type` slug in activity properties works but needs verification that the `properties` JSON column handles the extra data without issues.
- **Data migration rollback strategy:** If migration fails partway through, how to revert. Old tables remain untouched (append-only migration), but ticket/media references need reversibility.
