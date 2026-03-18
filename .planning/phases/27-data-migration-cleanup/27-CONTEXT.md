# Phase 27: Data Migration & Cleanup - Context

**Gathered:** 2026-03-19
**Status:** Ready for planning

<domain>
## Phase Boundary

Migrate all historical incident data from the 7 legacy tables (violations, accidents, apprehensions, cctv_requests, waste_disposals, electrical_incidents) to the unified `incidents` table. Update ticket morph references and Spatie media records to point to the new Incident model. Migrate activity log entries to unified log_name. Drop legacy tables and remove all old hardcoded incident code (models, controllers, Vue components, routes, tests, migrations, factories, seeders).

</domain>

<decisions>
## Implementation Decisions

### Migration Execution Model
- Dedicated Artisan command: `php artisan migrate:incidents`
- Supports `--dry-run` flag that counts records per type, flags issues (missing barangay, orphaned media), and reports summary without changing data
- Supports `--type={slug}` flag to migrate one incident type at a time for testing; `--all` (default) migrates all 7 types
- Idempotent: checks if record already migrated (by doc_number) and skips duplicates on rerun
- Wrapped in a single database transaction — all-or-nothing; if any record fails, everything rolls back
- Post-migration verification: compares old table counts vs new incidents table counts per type, verifies ticket morph counts and media counts, flags mismatches

### Ticket Morph Updates
- Handled inside the same Artisan command, within the same transaction
- Update tickets table: set `ticketable_type` to Incident morph alias, `ticketable_id` to new incident ID
- Old morph type references (violation, cctv_request, etc.) remapped to unified 'incident' alias

### Media Transfer
- Direct database update on `media` table rows: `model_type` → Incident, `model_id` → new incident ID
- `collection_name` → 'photos', add `slot` custom property matching the field_schema key (e.g., photo_before, photo_after, ovr_photo → corresponding slot values)
- No file moves needed — physical files stay in place, only database references change

### Activity Log Migration
- Update `activity_log` rows: `log_name` → 'incident', `subject_type` → Incident morph alias, `subject_id` → new incident ID
- Dashboard activity feed will show full historical activity after migration
- Old morph map aliases (6 legacy types) removed from `Relation::morphMap`; unified 'incident' alias added

### Old Table Disposition
- Drop all 7 legacy incident tables via a separate Laravel migration file (not inside the Artisan command)
- Migration file runs after the Artisan command succeeds — clean separation of concerns
- Standard Laravel rollback available on the drop migration

### Code Removal Scope — Remove Everything
- **Models:** Violation, Accident, Apprehension, CctvRequest, WasteDisposal, ElectricalIncident
- **Controllers:** ViolationController, AccidentController, ApprehensionController, CctvRequestController, WasteDisposalController, ElectricalIncidentController
- **FormRequests:** All legacy incident FormRequest classes
- **Exports:** All 7 module-specific export classes in app/Exports/ (already replaced by DynamicIncidentReportExport in Phase 26)
- **Vue components:** All TypeField components in resources/js/components/IncidentForm/TypeFields/ (AccidentFields, ApprehensionFields, ElectricalFields, RequestFields, ViolationOvrFields, ViolationNoOvrFields, WasteFields)
- **Vue pages:** All old module index pages in resources/js/pages/modules/ (violations/, accidents/, apprehensions/, cctv-requests/, waste-disposals/, electrical-incidents/)
- **Routes:** Remove all old module routes from routes/web.php (cctv-requests.*, violations.*, etc.) — no redirects, system is pre-launch
- **Tests:** Delete old Pest tests for legacy modules — Phases 21-26 have tests for the dynamic system
- **Migration files:** Delete old table creation migrations and modification migrations for legacy tables
- **Factories & Seeders:** Delete old model factories and DemoDataSeeder references for legacy models

### Claude's Discretion
- Field mapping logic: how old model columns map to custom_fields JSON keys (guided by IncidentTypeSeeder field_schema definitions)
- Batch/chunk size for processing records in the Artisan command
- Exact output formatting for dry-run report and progress display
- Order of operations within the migration command (which type first, media timing, etc.)
- Test strategy for the migration command itself
- How to handle edge cases (records with NULL fields, soft-deleted records, orphaned media)

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Migration Source (Old Models)
- `app/Models/Violation.php` — Source model for vio-ovr and vio-no-ovr types, media collections: photo_before, photo_after, ovr_photo
- `app/Models/Accident.php` — Source model for accident type, media collections: photo, ovr_photo
- `app/Models/Apprehension.php` — Source model for apprehension type, media collections: apprehension_photo, ovr_photo
- `app/Models/CctvRequest.php` — Source model for request type, media collection: scene_photo
- `app/Models/WasteDisposal.php` — Source model for waste type, media collections: photo_before, photo_after
- `app/Models/ElectricalIncident.php` — Source model for electrical type, media collection: photo

### Migration Target (New Unified Model)
- `app/Models/Incident.php` — Target unified model, custom_fields JSON, tickets() morph, photos media collection with slot custom property
- `app/Models/IncidentType.php` — field_schema definitions, slug, doc_number_module, allowed_roles
- `database/seeders/IncidentTypeSeeder.php` — Defines field_schema for all 7 types — critical reference for column-to-custom_fields mapping

### Ticket & Media Systems
- `app/Models/Ticket.php` — Polymorphic ticketable morph, needs morph type update
- `database/migrations/2026_03_16_183111_update_morph_types_in_spatie_tables.php` — Current morph alias mappings (to be updated)

### Old Routes & Controllers
- `routes/web.php` — Contains old module routes to remove
- `app/Http/Controllers/ViolationController.php` — Old controller to delete (and 5 others)

### Phase 26 Context
- `.planning/phases/26-service-layer-adaptation/26-CONTEXT.md` — Deferred items landing in Phase 27, data source decisions

### Requirements
- `.planning/REQUIREMENTS.md` — MIG-01 (data migration), MIG-02 (ticket morphs), MIG-03 (media transfer)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `IncidentTypeSeeder` field_schema definitions — direct mapping reference for old columns → custom_fields JSON keys
- `DocumentNumberService` — doc_number format is shared between old and new models, can match records by doc_number for idempotency
- `FieldSchemaValidator` — can validate migrated custom_fields against field_schema post-migration
- Existing `Incident` model relationships (tickets, media, barangay, operator, creator) — migration target already fully wired

### Established Patterns
- `firstOrCreate` idempotent pattern used in IncidentTypeSeeder — similar pattern useful for idempotent migration
- `InteractsWithMedia` on both old and new models — media table rows just need model_type/model_id update
- Spatie Activity Log with configurable `log_name` — activity_log rows just need log_name/subject_type/subject_id update
- Polymorphic morph map in AppServiceProvider — centralized place to update morph aliases

### Integration Points
- `Relation::morphMap()` in AppServiceProvider — remove 6 old aliases, ensure 'incident' alias for Incident model
- `routes/web.php` — remove old route groups after controllers deleted
- `media` table — update model_type, model_id, collection_name, custom_properties for transferred photos
- `activity_log` table — update log_name, subject_type, subject_id for historical entries
- `tickets` table — update ticketable_type, ticketable_id for morph references

</code_context>

<specifics>
## Specific Ideas

- Migration command should feel like a standard Laravel artisan command with clear progress output
- Dry-run report gives confidence before committing — shows record counts, potential issues, field mapping preview
- Single transaction ensures no partial state — either all data migrates or nothing changes
- Per-type filter (--type=violation) enables incremental testing during development
- Doc_number-based idempotency means the command can safely be rerun if interrupted

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 27-data-migration-cleanup*
*Context gathered: 2026-03-19*
