# Domain Pitfalls

**Domain:** Dynamic incident types & custom field builder for government CCTV system
**Researched:** 2026-03-18
**Confidence:** HIGH (based on direct codebase analysis + ecosystem research)

## Critical Pitfalls

Mistakes that cause rewrites, data loss, or extended outages.

### Pitfall 1: Data Migration Destroys Ticket Morph References

**What goes wrong:** The existing `tickets` table has `ticketable_type` values like `'cctv_request'`, `'violation'`, `'accident'` etc. pointing to IDs in 7 separate tables. If the data migration creates new Incident records with new auto-increment IDs, and you update `ticketable_id` to the new ID but forget to update `ticketable_type` from the old morph alias to `'incident'`, all ticket lookups break silently. The tickets load but `$ticket->ticketable` returns null.
**Why it happens:** The migration involves both ID changes and type changes. Missing either one breaks the relationship. The `enforceMorphMap` will throw `ClassMorphViolationException` if old aliases remain in the map but old models are deleted.
**Consequences:** All existing tickets become orphaned. Public tracking portal returns "ticket not found." Dashboard ticket widgets show zero data. Status transitions fail.
**Prevention:**
1. Migration must update BOTH `ticketable_type` AND `ticketable_id` in a single transaction per record
2. Build an ID mapping table during migration: `old_table -> old_id -> new_incident_id`
3. Verify counts before and after: `SELECT COUNT(*) FROM tickets` must match `SELECT COUNT(*) FROM tickets WHERE ticketable_type = 'incident'` after migration
4. Run the migration in a transaction with explicit verification queries
5. Keep old morph aliases in `enforceMorphMap` until migration is verified complete
**Detection:** After migration, run `Ticket::whereNull('ticketable_id')->orWhereNotIn('ticketable_type', ['incident'])->count()` -- must be 0.

### Pitfall 2: Spatie Media Transfer Breaks Photo URLs

**What goes wrong:** Spatie MediaLibrary stores `model_type` and `model_id` in the `media` table. When migrating from `CctvRequest` (morph alias: `cctv_request`) to `Incident` (morph alias: `incident`), you must update these columns. If you only update `model_type` but not `model_id` (because the new Incident has a different ID), all photo URLs resolve to the wrong record or return 404.
**Why it happens:** Media records reference the old model's ID. New Incident records get new auto-increment IDs that don't match.
**Consequences:** All historical incident photos appear missing. Evidence integrity compromised for a government system.
**Prevention:**
1. Use the same ID mapping table as ticket migration
2. Update `media.model_type` to `'incident'` AND `media.model_id` to the new incident ID
3. Do NOT change the actual files on disk -- only the database references
4. Verify: `SELECT COUNT(*) FROM media WHERE model_type NOT IN ('incident', 'user', ...)` should be 0 after migration
**Detection:** Spot-check 10 migrated incidents that had photos. Verify `$incident->getFirstMediaUrl('photo_before')` returns a valid URL.

### Pitfall 3: field_schema Format Lock-In

**What goes wrong:** You design the field_schema JSON format, seed the 7 existing types with it, build the DynamicFieldRenderer and FieldSchemaBuilder around it, then realize you need a property that doesn't fit (e.g., conditional visibility, field grouping, default values). Changing the schema format after data is in production requires a data migration of ALL incident_types rows.
**Why it happens:** Schema design is done early when not all requirements are visible. The JSON format becomes a contract between 4 consumers: database storage, backend validation, frontend rendering, and admin builder.
**Consequences:** Either you hack around the schema limitations or you run a migration to update all field_schema JSON values plus update all 4 consumers.
**Prevention:**
1. Include a `version` field in the schema format from day one: `{"version": 1, "fields": [...]}`
2. Design the schema format BEFORE building any consumers. Review it against ALL 7 existing type definitions
3. Include optional/nullable properties in the initial spec even if not used yet: `conditions`, `group`, `help_text`, `default`
4. Write a schema validation function that can be run against all stored schemas to verify they match the expected format
**Detection:** Before each phase ships, run schema validation against all stored field_schema values.

### Pitfall 4: Losing the ViolationNoOvr Distinction

**What goes wrong:** The existing system has two "violation" types that share the `violations` table distinguished by `has_ovr` boolean. If you create a single "Violation" IncidentType in the new system, you lose the distinction. If you create two separate IncidentTypes ("Violation with OVR" and "Violation without OVR"), you need different field schemas -- one has `ovr_number` and `enforcer_name` (required), the other has `action_taken` and `outcome` (required).
**Why it happens:** The current system uses a shared model with a boolean flag plus different validation rules. The new system uses separate IncidentTypes each with their own field_schema.
**Consequences:** If merged into one type, validation becomes complex (ovr_number required only when has_ovr is true). If separated, data migration must split the violations table into two sets of Incident records.
**Prevention:** Create two separate IncidentTypes: "Violation w/ OVR" and "Violation w/o OVR" -- each with the correct field_schema. This matches the existing TypeSelector UI which already shows them as separate cards. During data migration, split violations by `has_ovr` column.
**Detection:** After migration, verify `SELECT COUNT(*) FROM violations WHERE has_ovr = 1` matches the count of incidents with "Violation w/ OVR" type, and similarly for `has_ovr = 0`.

## Moderate Pitfalls

### Pitfall 5: registerMediaCollections Called Before Type Loaded

**What goes wrong:** Spatie's `registerMediaCollections()` is called when the model is instantiated, before relationships are loaded. If the Incident model tries to access `$this->incidentType->photo_slots` in this method, it triggers a database query for every model instantiation -- or worse, returns null if the type isn't loaded.
**Why it happens:** MediaLibrary calls `registerMediaCollections()` during model boot. The `incidentType` relationship isn't eager-loaded at that point.
**Prevention:**
1. Register a broad set of known collection names, or
2. Check `$this->incident_type_id` existence before accessing relationship, or
3. Use a static registry of known photo collection names loaded from cache
4. Best approach: always eager-load `incidentType` when you need media, and handle the null case gracefully in `registerMediaCollections()`
**Detection:** N+1 query detection via Laravel Debugbar or `DB::listen()` during testing.

### Pitfall 6: Dynamic Validation Bypass via incident_type_id Tampering

**What goes wrong:** The StoreIncidentRequest loads the IncidentType by `incident_type_id` from the request, then generates validation rules from its field_schema. A malicious user could submit `incident_type_id` for a type with no required fields, then manually POST custom_fields for a different type.
**Why it happens:** The validation rules are generated from the submitted type ID, not from the actual data.
**Prevention:**
1. Validate `incident_type_id` exists and is active in shared rules
2. After validation passes, the IncidentService uses the SAME IncidentType instance to create the record
3. The custom_fields are validated against the type's schema -- extra fields are stripped, missing required fields fail
4. Authorization gate checks the type's `allowed_roles` against the authenticated user
**Detection:** Write a test that submits mismatched incident_type_id and custom_fields; verify validation fails.

### Pitfall 7: Dashboard Performance with Unified Table

**What goes wrong:** DashboardService currently runs 6 separate COUNT queries -- one per model. After migration, all queries hit one `incidents` table. If you add `GROUP BY incident_type_id` to get per-type counts, the query is actually faster (single table scan vs 6). BUT if you also filter by `custom_fields->some_key`, the JSON extraction on every row kills performance.
**Why it happens:** JSON WHERE clauses cannot use standard indexes.
**Prevention:**
1. Dashboard queries should ONLY filter on indexed columns: `incident_date`, `barangay_id`, `incident_type_id`
2. Do NOT add custom_fields filters to dashboard queries
3. Add compound index: `(incident_type_id, incident_date)` for the most common grouping pattern
4. If a specific custom field needs filtering (e.g., violation_type), create a generated column with an index
**Detection:** Run `EXPLAIN` on dashboard queries after migration. No full table scans.

### Pitfall 8: FieldSchemaBuilder Produces Invalid Schema

**What goes wrong:** The admin field builder UI lets users create fields, but doesn't validate the schema comprehensively. An admin creates a select field with no options, a text field with max_length of 0, or duplicate field keys. The backend validation rule generator crashes or produces unexpected behavior.
**Why it happens:** The builder UI doesn't enforce all the same constraints as the schema consumer.
**Prevention:**
1. Validate field_schema on save in the IncidentType model or service:
   - No duplicate keys
   - Select fields must have at least 1 option
   - max_length must be positive integer
   - key must be snake_case alphanumeric
   - type must be in allowed list
2. Write an `IncidentTypeService::validateFieldSchema()` method used by both the admin controller and the seeder
**Detection:** Write a test that submits invalid schemas and verifies they're rejected.

## Minor Pitfalls

### Pitfall 9: Sidebar Navigation Stale After Type Changes

**What goes wrong:** If incident types are cached in the sidebar layout, adding/deactivating a type doesn't update navigation until cache expires or page refreshes.
**Prevention:** Use Inertia shared data for sidebar links, updated on every request. At 14 operators, the query cost is negligible. OR use a simple cache tag that's flushed when IncidentType changes.

### Pitfall 10: Document Number Counter Table Conflicts

**What goes wrong:** When seeding new IncidentTypes with new `doc_number_module` values, the `document_number_counters` table doesn't have rows for those modules yet. This is actually fine -- `DocumentNumberService::generate()` creates the row on first use. But if you change an existing type's `doc_number_module`, the counter resets to 1 for the new module name.
**Prevention:** Warn admins that changing doc_number_module resets the counter. Consider making doc_number_module immutable after type creation.

### Pitfall 11: Activity Log Loses Type-Specific Filtering

**What goes wrong:** Currently, `DashboardService::getRecentActivity()` filters by `log_name IN ('cctv_request', 'violation', ...)`. After migration, all incidents use log_name `'incident'`. Filtering activity by incident type requires joining through the subject relationship.
**Prevention:** Store the incident type slug in the activity log properties: `$activity->properties->put('incident_type', $this->incidentType->slug)`. Then filter: `Activity::where('properties->incident_type', $slug)`.

## Phase-Specific Warnings

| Phase Topic | Likely Pitfall | Mitigation |
|-------------|---------------|------------|
| Schema & Models | field_schema format lock-in (Pitfall 3) | Design format first, review against all 7 types, include version number |
| Admin CRUD | Invalid schema from builder (Pitfall 8) | Server-side schema validation on IncidentType save |
| Dynamic Form | registerMediaCollections N+1 (Pitfall 5) | Eager-load incidentType; guard null in registerMediaCollections |
| Dynamic Form | Validation bypass (Pitfall 6) | Validate incident_type_id exists; use same type instance for creation |
| Service Rewrite | Dashboard JSON filter perf (Pitfall 7) | Only filter on indexed columns; no custom_fields in dashboard WHERE |
| Data Migration | Ticket morph break (Pitfall 1) | Transaction with ID mapping; count verification before/after |
| Data Migration | Media URL break (Pitfall 2) | Same ID mapping; model_type + model_id update together |
| Data Migration | ViolationNoOvr split (Pitfall 4) | Two separate IncidentTypes; split by has_ovr in migration |
| Cleanup | Activity log filter break (Pitfall 11) | Store incident_type slug in activity properties |

## Sources

- Direct codebase analysis of all 7 incident models, services, and controllers (HIGH confidence)
- [Laravel Custom Fields: JSON, EAV, or Same Table](https://laraveldaily.com/post/laravel-custom-fields-json-eav-model-same-table) -- JSON performance characteristics
- [Spatie MediaLibrary Docs](https://spatie.be/docs/laravel-medialibrary/v11/working-with-media-collections/defining-media-collections) -- collection registration behavior
- [MySQL JSON Index with Generated Columns](https://emincanozcan.com/blog/mysql-json-index-and-laravel) -- JSON query performance
- Previous v2.0 phase summaries documenting enforceMorphMap expansion issues
