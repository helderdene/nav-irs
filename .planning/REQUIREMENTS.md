# Requirements: CCTV-MES v3.0

**Defined:** 2026-03-18
**Core Value:** CCTV operators can accurately log, track, and retrieve incident records with enforced data consistency. Incident reports become actionable tickets tracked from report to resolution.

## v3.0 Requirements

Requirements for Dynamic Incident Types & Categories milestone. Each maps to roadmap phases.

### Category Management

- [x] **CAT-01**: Admin can create incident categories with name, description, icon, and color
- [x] **CAT-02**: Admin can edit and delete incident categories
- [x] **CAT-03**: Admin can set display order of categories in sidebar and type selector

### Incident Type Management

- [x] **TYPE-01**: Admin can create incident types within a category with name, description, and icon
- [x] **TYPE-02**: Admin can edit incident type details and reassign to different category
- [x] **TYPE-03**: Admin can deactivate/reactivate incident types (soft-disable preserves history)
- [x] **TYPE-04**: Admin can configure which roles can see and create each incident type
- [x] **TYPE-05**: Admin can clone an existing type's field configuration as a new type

### Custom Field Builder

- [x] **FIELD-01**: Admin can define custom fields per incident type (text, number, dropdown, date, checkbox, file upload)
- [x] **FIELD-02**: Admin can mark each custom field as required or optional
- [x] **FIELD-03**: Admin can set display order of custom fields within a type
- [x] **FIELD-04**: Admin can drag-and-drop to reorder custom fields visually
- [x] **FIELD-05**: Admin can define dropdown options for dropdown-type fields

### Dynamic Form

- [x] **FORM-01**: Incident form renders fields dynamically from type's field schema instead of hardcoded components
- [x] **FORM-02**: Server-side validation rules are generated dynamically from field schema definitions
- [x] **FORM-03**: Type selector displays categories and types from database with icons and colors
- [x] **FORM-04**: Photo upload slots are configurable per incident type via field schema

### Dynamic Listing & Navigation

- [x] **LIST-01**: Unified incident listing page shows dynamic columns based on selected type's field schema
- [x] **LIST-02**: Sidebar navigation dynamically renders categories and types from database
- [x] **LIST-03**: Incident listing supports filtering, sorting, and pagination on dynamic fields

### Service Layer

- [x] **SVC-01**: Dashboard analytics work with unified incident model (summary cards, charts, activity feed)
- [x] **SVC-02**: Report exports generate dynamic columns from field schema for any incident type
- [x] **SVC-03**: Ticketing system creates and tracks tickets for dynamically-created incident types

### Data Migration

- [x] **MIG-01**: All historical data from 7 existing incident tables is migrated to unified incidents table
- [x] **MIG-02**: Ticket morph references are updated to point to unified Incident model
- [x] **MIG-03**: Spatie media records are transferred to unified Incident model preserving all photos
- [x] **MIG-04**: Existing 7 incident types are seeded as dynamic type definitions with correct field schemas

## Future Requirements

### Custom Field Builder Enhancements

- **FIELD-06**: Conditional field visibility (show/hide fields based on another field's value)
- **FIELD-07**: Field grouping/sections within a type's form
- **FIELD-08**: Field-level help text and placeholder customization

### Reporting Enhancements

- **RPT-01**: Admin can configure custom report templates per incident type
- **RPT-02**: Cross-type comparative reports with dynamic field mapping

## Out of Scope

| Feature | Reason |
|---------|--------|
| Full layout/form builder (drag sections, columns, tabs) | Over-engineering -- field list with ordering is sufficient for government use |
| Calculated/formula fields | Mini-DSL complexity not justified at 14-operator scale |
| Per-type ticket lifecycles | Forward-only lifecycle is a governance decision, not a type-level config |
| Field versioning/schema history | Append-only field changes sufficient; full versioning adds complexity without clear value |
| Public submission of dynamic types | Intake stays operator-driven per v2.0 decision |

## Traceability

Which phases cover which requirements. Updated during roadmap creation.

| Requirement | Phase | Status |
|-------------|-------|--------|
| CAT-01 | Phase 22 | Complete |
| CAT-02 | Phase 22 | Complete |
| CAT-03 | Phase 22 | Complete |
| TYPE-01 | Phase 22 | Complete |
| TYPE-02 | Phase 22 | Complete |
| TYPE-03 | Phase 22 | Complete |
| TYPE-04 | Phase 22 | Complete |
| TYPE-05 | Phase 22 | Complete |
| FIELD-01 | Phase 23 | Complete |
| FIELD-02 | Phase 23 | Complete |
| FIELD-03 | Phase 23 | Complete |
| FIELD-04 | Phase 23 | Complete |
| FIELD-05 | Phase 23 | Complete |
| FORM-01 | Phase 24 | Complete |
| FORM-02 | Phase 24 | Complete |
| FORM-03 | Phase 24 | Complete |
| FORM-04 | Phase 24 | Complete |
| LIST-01 | Phase 25 | Complete |
| LIST-02 | Phase 25 | Complete |
| LIST-03 | Phase 25 | Complete |
| SVC-01 | Phase 26 | Complete |
| SVC-02 | Phase 26 | Complete |
| SVC-03 | Phase 26 | Complete |
| MIG-01 | Phase 27-01 | Complete |
| MIG-02 | Phase 27-01 | Complete |
| MIG-03 | Phase 27-01 | Complete |
| MIG-04 | Phase 21 | Complete |

**Coverage:**
- v3.0 requirements: 27 total
- Mapped to phases: 27
- Unmapped: 0

---
*Requirements defined: 2026-03-18*
*Last updated: 2026-03-18 after roadmap creation*
