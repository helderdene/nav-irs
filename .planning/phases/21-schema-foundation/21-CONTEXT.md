# Phase 21: Schema Foundation - Context

**Gathered:** 2026-03-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Create the data infrastructure for dynamic incident categories, types, and field schemas. The 3 new models (IncidentCategory, IncidentType, Incident) with migrations, the field_schema JSON format, a seeder for the existing 7 hardcoded types, and a DocumentNumberService adaptation. Old incident models and code remain untouched — both systems coexist until Phase 27.

</domain>

<decisions>
## Implementation Decisions

### Category Grouping
- 3 initial categories: **Traffic Enforcement** (Violation w/ OVR, Violation w/o OVR, Vehicular Accident, Apprehension), **Environmental** (Waste Disposal, Electrical Incident), **Services** (CCTV Footage Request)
- Categories are fully dynamic — admins can create, edit, reorder, and delete categories (CRUD in Phase 22). The 3 initial categories are seeds, not hardcoded
- Each category has: name, icon (Lucide icon name string), color (Tailwind preset palette key e.g. 'red', 'green', 'blue'), sort_order
- No description field on categories — just name, icon, color, sort_order
- Categories with zero active types auto-hide from sidebar
- Deactivated types are hidden from sidebar and type selector (not grayed out)
- Violations w/ OVR and w/o OVR remain as two separate incident types (not merged with OVR toggle)

### IncidentType Model Fields
- name, slug (auto-generated from name), description, icon (Lucide name), incident_category_id (FK), sort_order, is_active (boolean), allowed_roles (JSON array e.g. ['admin','operator']), field_schema (JSON), doc_number_suffix (string, nullable), doc_number_module (string, nullable)
- Role permissions stored as JSON array on IncidentType — not spatie/laravel-permission granular permissions
- Slug auto-generated from name, not admin-editable

### Shared Fields (Incident Table Columns)
- incident_type_id (FK to incident_types), doc_number (unique), date (date), time (time), location (string), barangay_id (FK nullable), operator_id (FK nullable), notes (text nullable), created_by (FK), custom_fields (JSON), timestamps, soft_deletes
- Date and time remain separate columns (not merged into single timestamp)
- Everything type-specific goes in custom_fields JSON — including: violation_type, vehicle_type, plate_number, enforcer_name, ovr_number, action_taken, outcome, party_type, vehicles_involved, case_type, requesting_party, result, status, csp_number, approved_by, approved_at, cenro_notes, cleanup_at, ctpmo_name
- CCTV Request workflow fields (status, result, approved_by, approved_at) also go in custom_fields

### Photo Handling
- Incident model registers a single generic media collection: 'photos' (multi-file)
- Photo slots are defined as separate field entries in field_schema with type: 'photo'
- Each photo field has a key (e.g. 'photo_before') and label (e.g. 'Before Photo')
- Spatie media items are tagged with custom property 'slot' matching the field key
- Photo labels in the upload UI come from field_schema label, not hardcoded

### field_schema JSON Format
- Stored as a flat JSON array of field objects on IncidentType, sorted by sort_order
- 8 supported field types: text, textarea, number, select, combobox, date, checkbox, photo
- Each field object has: key (string, unique within type), type (string), label (string), required (boolean), sort_order (integer)
- Select fields add: options (array of simple strings — stored value equals display label)
- Combobox fields add: options (array of strings), allow_custom (boolean) — for searchable autocomplete with optional free text entry
- Photo fields configure media collection slots
- No placeholder, help_text, or default_value — essential metadata only
- Conditional field visibility (depends_on) is out of scope (Future Requirement FIELD-06)
- Listing column display config deferred to Phase 25
- Dropdown options (e.g. 21 violation types, 12 vehicle types) embedded directly in field_schema options array — no separate options table

### field_schema Validation
- PHP validator only (FormRequest or service method) — no database-level JSON schema constraint
- Validates required keys (key, type, label), valid type values, unique keys within schema

### Document Numbering
- IncidentType model has doc_number_suffix (string, nullable) and doc_number_module (string, nullable) columns
- Existing suffixes seeded: -A (Violation w/ OVR), empty (Violation w/o OVR, CCTV Request, Waste Disposal), -MA (Accident), -R (Apprehension), -E (Electrical)
- Per-type daily counters with shared namespace support — both violation types share 'violation' module counter
- Defaults to slug-based values when admin doesn't set them (doc_number_module = slug, doc_number_suffix = empty)
- DocumentNumberService refactored in Phase 21 to add generateForType(IncidentType $type) method — existing methods kept for backward compatibility

### Model Relationships & Patterns
- IncidentCategory hasMany IncidentType
- IncidentType belongsTo IncidentCategory, hasMany Incident
- Incident belongsTo IncidentType, belongsTo Barangay, belongsTo Operator, belongsTo User (creator)
- Incident hasOneThrough IncidentCategory via IncidentType (convenience accessor)
- Incident morphMany Ticket (wired now, not deferred to Phase 27)
- FK restrict on incident_types.incident_category_id (prevent deleting categories with types)
- Soft deletes on IncidentCategory, IncidentType, and Incident
- LogsActivity (Spatie activity log) on Incident model
- HasMedia (Spatie MediaLibrary) on Incident model

### Enum Handling
- Existing PHP enums (ViolationOutcome, AccidentPartyType, CctvRequestResult, CctvRequestStatus) kept until Phase 27 removes old code
- TicketStatus and TicketSourceType remain as PHP enums permanently — they're governance-level, not type-configurable
- Seeded field_schema options match existing enum values exactly (e.g. 'Resolved', 'POSITIVE') for data migration consistency

### Seeding
- Single IncidentTypeSeeder creates 3 categories + 7 incident types with full field_schema definitions
- Called from DatabaseSeeder alongside existing seeders

### Claude's Discretion
- Exact migration column types and index strategy
- Factory implementation details for new models
- Internal structure of the PHP schema validator
- Test strategy and coverage scope

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Existing Models & Services
- `app/Models/Violation.php` — VIOLATION_TYPES constant (21 items), VEHICLE_TYPES constant (12 items), media collections, field definitions
- `app/Models/Accident.php` — AccidentPartyType enum usage, media collections
- `app/Models/Apprehension.php` — Field overlap with violations, media collections
- `app/Models/WasteDisposal.php` — cleanup_at field, cenro_notes, media collections
- `app/Models/ElectricalIncident.php` — Minimal fields, media collection
- `app/Models/CctvRequest.php` — CASE_TYPES constant (19 items), workflow status/result fields, media collection
- `app/Models/Ticket.php` — Polymorphic morphTo ticketable relationship, TicketStatus/TicketSourceType enums
- `app/Services/IncidentService.php` — typeMap configuration, mapPayload(), handlePhotos() photo slot mapping
- `app/Services/DocumentNumberService.php` — Module codes, suffix pattern, daily counter logic
- `app/Http/Requests/Incident/StoreIncidentRequest.php` — Type-specific validation rules for all 7 types

### Existing Frontend Components
- `resources/js/components/IncidentForm/TypeSelector.vue` — TypeCard structure (slug, icon, name, description), role-based filtering
- `resources/js/components/IncidentForm/TypeFields/*.vue` — 7 TypeField components showing exact fields per type
- `resources/js/components/FormCombobox.vue` — Existing combobox component for searchable selects

### Requirements
- `.planning/REQUIREMENTS.md` — MIG-04 (seed existing 7 types as dynamic definitions), FIELD-01 through FIELD-05 (field type requirements)

### Roadmap
- `.planning/ROADMAP.md` — Phase 21 success criteria, phase dependency chain

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `DocumentNumberService` — Refactor to add generateForType() method; existing generateNumber() stays for backward compat
- `IncidentService::typeMap` — Reference for type slug → model/module/suffix/route mapping; field_schema seeds should capture equivalent data
- Spatie MediaLibrary, LogsActivity, SoftDeletes traits — all existing incident models use these; Incident model follows same pattern
- `FormCombobox.vue` — Existing searchable select component; validates the combobox field type decision

### Established Patterns
- Model + Migration + Factory + Seeder pattern used throughout codebase
- Deactivate-only pattern (Department model) — matches IncidentType is_active approach
- JSON casts via casts() method on models (not $casts property)
- FK restrict pattern (departments) — matches category delete protection
- Polymorphic morph for tickets — Incident model adds morphMany('Ticket')

### Integration Points
- DatabaseSeeder — new IncidentTypeSeeder added to call chain
- DocumentNumberService — gains generateForType(IncidentType) alongside existing methods
- Ticket model — ticketable morph map needs 'incident' => Incident::class entry (Relation::morphMap)

</code_context>

<specifics>
## Specific Ideas

No specific requirements — open to standard approaches

</specifics>

<deferred>
## Deferred Ideas

- Conditional field visibility (depends_on rules) — Future Requirement FIELD-06, not v3.0 scope
- Field grouping/sections within a type's form — Future Requirement FIELD-07
- Listing column display configuration (show_in_list flag) — Phase 25 handles this
- Shared dropdown option sets across types (e.g., reusable vehicle_types) — potential future enhancement if admin requests

</deferred>

---

*Phase: 21-schema-foundation*
*Context gathered: 2026-03-18*
