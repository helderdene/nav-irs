# Phase 27: Data Migration & Cleanup - Research

**Researched:** 2026-03-19
**Domain:** Laravel data migration, polymorphic morph updates, Spatie MediaLibrary/ActivityLog migration, legacy code removal
**Confidence:** HIGH

## Summary

Phase 27 migrates all historical incident data from 7 legacy tables (violations, accidents, apprehensions, cctv_requests, waste_disposals, electrical_incidents) into the unified `incidents` table. This involves three coordinated data transformations: (1) mapping old model columns to shared fields + custom_fields JSON, (2) updating polymorphic morph references in tickets, media, and activity_log tables, and (3) removing all legacy code (models, controllers, routes, Vue components, tests, migrations, factories, seeders).

The migration is well-constrained: each old model has a known column set, a known doc_number format, known media collections, and a known activity log log_name. The field_schema definitions in IncidentTypeSeeder provide an exact mapping contract between old columns and custom_fields JSON keys. The physical media files stay in place -- only database references change.

**Primary recommendation:** Build a single `migrate:incidents` Artisan command that processes all 7 types within one transaction, with dry-run capability and per-type filtering. Follow with a separate Laravel migration to drop legacy tables, then systematic code removal.

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Dedicated Artisan command: `php artisan migrate:incidents`
- Supports `--dry-run` flag that counts records per type, flags issues (missing barangay, orphaned media), and reports summary without changing data
- Supports `--type={slug}` flag to migrate one incident type at a time for testing; `--all` (default) migrates all 7 types
- Idempotent: checks if record already migrated (by doc_number) and skips duplicates on rerun
- Wrapped in a single database transaction -- all-or-nothing; if any record fails, everything rolls back
- Post-migration verification: compares old table counts vs new incidents table counts per type, verifies ticket morph counts and media counts, flags mismatches
- Ticket morph updates handled inside the same Artisan command, within the same transaction
- Update tickets table: set `ticketable_type` to Incident morph alias, `ticketable_id` to new incident ID
- Media transfer: Direct database update on `media` table rows: `model_type` -> Incident, `model_id` -> new incident ID; `collection_name` -> 'photos', add `slot` custom property
- Activity log migration: Update `activity_log` rows: `log_name` -> 'incident', `subject_type` -> Incident morph alias, `subject_id` -> new incident ID
- Drop all 7 legacy tables via a separate Laravel migration file (not inside the Artisan command)
- Code removal scope: all 6 old models, 6 old controllers, all legacy FormRequests, all old TypeField Vue components, all old module index pages, old routes, old tests, old migration files, old factories, old seeders/seeder references

### Claude's Discretion
- Field mapping logic: how old model columns map to custom_fields JSON keys (guided by IncidentTypeSeeder field_schema definitions)
- Batch/chunk size for processing records in the Artisan command
- Exact output formatting for dry-run report and progress display
- Order of operations within the migration command (which type first, media timing, etc.)
- Test strategy for the migration command itself
- How to handle edge cases (records with NULL fields, soft-deleted records, orphaned media)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| MIG-01 | All historical data from 7 existing incident tables is migrated to unified incidents table | Field mapping tables below map every column from each of the 7 old models to incidents.shared_fields + custom_fields JSON. IncidentTypeSeeder field_schema is the authoritative mapping contract. |
| MIG-02 | Ticket morph references are updated to point to unified Incident model | Morph map in AppServiceProvider shows current 6 legacy aliases. Tickets table uses `morphs('ticketable')` columns. Old-to-new ID mapping from MIG-01 provides the ticketable_id update values. |
| MIG-03 | Spatie media records are transferred to unified Incident model preserving all photos | Media collection mapping table below maps each old model's named collections to unified 'photos' collection with slot custom property. No file moves needed -- only media table row updates. |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| Laravel Framework | v12 | Artisan commands, DB transactions, migrations | Project foundation |
| Spatie MediaLibrary | (installed) | Media table structure, model_type/model_id columns | Already used by all old and new models |
| Spatie ActivityLog | (installed) | Activity_log table structure, log_name/subject_type columns | Already used by all models |
| Pest | v4 | Testing migration command | Project test framework |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| laravel/prompts | v0 | Progress bars and output formatting in Artisan command | For migration command console output |

**No new dependencies needed.** This phase uses only existing packages.

## Architecture Patterns

### Recommended Project Structure

No new directories needed. Files to create:

```
app/Console/Commands/MigrateIncidents.php    # Artisan command
database/migrations/YYYY_MM_DD_HHMMSS_drop_legacy_incident_tables.php  # Drop migration
tests/Feature/MigrateIncidentsCommandTest.php  # Command test
```

### Pattern 1: Column-to-CustomFields Mapping

**What:** Each old model type has a deterministic mapping from database columns to the unified Incident model's shared fields + custom_fields JSON. The IncidentTypeSeeder field_schema is the authoritative source for custom_fields keys.

**Shared fields (same for all 7 types):**
- `doc_number` -> `incidents.doc_number`
- `{date_column}` -> `incidents.date` (varies: violation_date, accident_date, apprehension_date, request_date, incident_date)
- `time` -> `incidents.time`
- `location` -> `incidents.location`
- `barangay_id` -> `incidents.barangay_id`
- `operator_id` -> `incidents.operator_id`
- `notes` -> `incidents.notes` (except CctvRequest which uses `remarks`)
- `created_by` -> `incidents.created_by`
- `created_at` -> `incidents.created_at`
- `updated_at` -> `incidents.updated_at`
- `deleted_at` -> `incidents.deleted_at`

**incident_type_id:** Resolved by looking up IncidentType by slug.

### Pattern 2: Per-Type Field Mapping Tables

**Violation (has_ovr=true) -> slug: 'vio-ovr'**

| Old Column | custom_fields Key | Notes |
|------------|------------------|-------|
| violation_type | violation_type | Direct copy |
| vehicle_type | vehicle_type | Direct copy, nullable |
| plate_number | plate_number | Direct copy, nullable |
| enforcer_name | enforcer_name | Direct copy, nullable |
| ovr_number | ovr_number | Direct copy |

**Violation (has_ovr=false) -> slug: 'vio-no-ovr'**

| Old Column | custom_fields Key | Notes |
|------------|------------------|-------|
| violation_type | violation_type | Direct copy |
| vehicle_type | vehicle_type | Direct copy, nullable |
| plate_number | plate_number | Direct copy, nullable |
| action_taken | action_taken | Direct copy |
| outcome | outcome | Cast enum->value string |

**Accident -> slug: 'accident'**

| Old Column | custom_fields Key | Notes |
|------------|------------------|-------|
| party_type | party_type | Cast enum->value string |
| vehicles_involved | vehicles_involved | Direct copy |
| ovr_number | ovr_number | Direct copy, nullable |

**Apprehension -> slug: 'apprehension'**

| Old Column | custom_fields Key | Notes |
|------------|------------------|-------|
| violation_type | violation_type | Direct copy |
| vehicle_type | vehicle_type | Direct copy, nullable |
| plate_number | plate_number | Direct copy |
| ctpmo_name | ctpmo_name | Direct copy |
| ovr_number | ovr_number | Direct copy |

**CctvRequest -> slug: 'request'**

| Old Column | custom_fields Key | Notes |
|------------|------------------|-------|
| case_type | case_type | Direct copy |
| case_type_other | case_type_other | Direct copy, nullable |
| requesting_party | requesting_party | Direct copy, nullable |
| result | result | Cast enum->value string (POSITIVE/NEGATIVE/PENDING) |
| status | status | Cast enum->value string (open/for_approval/approved/closed) |
| csp_number | csp_number | Direct copy, nullable |
| approved_by | approved_by | Store as user ID integer (or resolve to name) |
| approved_at | approved_at | Cast datetime->string |

Note: CctvRequest.remarks maps to incidents.notes (not custom_fields).

**WasteDisposal -> slug: 'waste'**

| Old Column | custom_fields Key | Notes |
|------------|------------------|-------|
| action_taken | action_taken | Direct copy |
| cenro_notes | cenro_notes | Direct copy, nullable |
| cleanup_at | cleanup_at | Cast datetime->string (Y-m-d format for date field type) |

**ElectricalIncident -> slug: 'electrical'**

| Old Column | custom_fields Key | Notes |
|------------|------------------|-------|
| action_taken | action_taken | Direct copy |

### Pattern 3: Media Collection Mapping

Each old model uses named Spatie media collections. The new Incident model uses a single 'photos' collection with a `slot` custom property.

| Old Model | Old Collection | New collection_name | New slot custom property |
|-----------|---------------|--------------------|-----------------------|
| Violation (OVR) | photo_before | photos | photo_before |
| Violation (OVR) | photo_after | photos | photo_after |
| Violation (OVR) | ovr_photo | photos | photo_ovr |
| Violation (no OVR) | photo_before | photos | photo_before |
| Violation (no OVR) | photo_after | photos | photo_after |
| Accident | photo | photos | photo_scene |
| Accident | ovr_photo | photos | photo_ovr |
| Apprehension | apprehension_photo | photos | photo_scene |
| Apprehension | ovr_photo | photos | photo_ovr |
| CctvRequest | scene_photo | photos | photo_scene |
| WasteDisposal | photo_before | photos | photo_before |
| WasteDisposal | photo_after | photos | photo_after |
| ElectricalIncident | photo | photos | photo_scene |

### Pattern 4: Activity Log Mapping

| Old Model | Old log_name | New log_name | New subject_type |
|-----------|-------------|-------------|-----------------|
| Violation | violation | incident | incident |
| Accident | accident | incident | incident |
| Apprehension | apprehension | incident | incident |
| CctvRequest | cctv_request | incident | incident |
| WasteDisposal | waste_disposal | incident | incident |
| ElectricalIncident | electrical_incident | incident | incident |

### Pattern 5: Morph Map Updates

Current morph map in AppServiceProvider includes 6 legacy aliases that must be removed after migration:
- `cctv_request`, `violation`, `accident`, `apprehension`, `waste_disposal`, `electrical_incident`

The `incident` alias already exists. After migration, only `incident` is needed for incident-related morphs.

Affected tables:
- `tickets.ticketable_type` -- update old aliases to 'incident'
- `media.model_type` -- update old aliases to 'incident'
- `activity_log.subject_type` -- update old aliases to 'incident'

### Pattern 6: Violation Splitting

Violations table has both OVR and non-OVR records distinguished by `has_ovr` boolean. These map to two different IncidentType slugs:
- `has_ovr = true` -> IncidentType slug `vio-ovr`
- `has_ovr = false` -> IncidentType slug `vio-no-ovr`

This is the ONLY model that splits into two types during migration. All other models have a 1:1 mapping.

### Pattern 7: Command Structure

```php
class MigrateIncidents extends Command
{
    protected $signature = 'migrate:incidents
        {--dry-run : Preview migration without changing data}
        {--type= : Migrate specific type only (slug)}';

    // Type config: old model class, slug, date column, notes column, custom fields mapper
    // Process: load IncidentType by slug, chunk old records, create Incident, update media/tickets/activity_log
    // Verification: compare counts per type
}
```

### Anti-Patterns to Avoid
- **Using Eloquent model events during migration:** The Incident model has LogsActivity trait. Bulk-creating via Eloquent would trigger activity log events, creating duplicate log entries. Use `Model::withoutEvents()` wrapper or insert via query builder to avoid triggering observers/activity logging during migration.
- **Moving physical files:** Only database references change. Never copy/move actual media files on disk.
- **Creating separate transactions per type:** User locked decision is single transaction wrapping everything.
- **Using DB::raw for morph updates without the morph map:** The enforceMorphMap is active, so morph aliases (not FQCNs) are stored in the database. Update `violation` -> `incident`, not `App\Models\Violation` -> `App\Models\Incident`.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Progress bars | Custom console output | Laravel `$this->withProgressBar()` or `laravel/prompts` progress | Built-in, handles edge cases |
| Transaction management | Manual begin/commit/rollback | `DB::transaction(fn() => ...)` | Automatic rollback on exception |
| Chunked processing | Manual offset/limit | `Model::query()->chunk(200, fn($chunk) => ...)` | Memory-efficient, cursor-based |
| Morph type resolution | Hardcoded class name strings | `Relation::getMorphedModel('incident')` or use the alias directly | Consistent with enforceMorphMap |

## Common Pitfalls

### Pitfall 1: Activity Log Double-Logging
**What goes wrong:** Creating Incident records via Eloquent triggers the LogsActivity trait, generating new "created" activity log entries on top of the migrated historical entries.
**Why it happens:** The Incident model uses `LogsActivity` trait which auto-logs on create/update.
**How to avoid:** Wrap migration in `Activity::withoutLogs(fn() => ...)` or use `Incident::withoutEvents(fn() => ...)` to suppress all model events during migration.
**Warning signs:** Activity log entry count doubles after migration.

### Pitfall 2: Enum Values in custom_fields
**What goes wrong:** Old models cast columns to PHP enums (ViolationOutcome, AccidentPartyType, CctvRequestResult, CctvRequestStatus). If you access them through Eloquent, you get enum instances, not strings.
**Why it happens:** Model casts() method auto-casts to enum objects.
**How to avoid:** Use `->getRawOriginal('column')` or `->getAttributes()['column']` to get raw string values, or explicitly call `->value` on the enum. For custom_fields JSON, store the string value, not the enum object.
**Warning signs:** custom_fields contains serialized objects instead of plain strings.

### Pitfall 3: Soft-Deleted Records
**What goes wrong:** Forgetting to include soft-deleted records in the migration query. Default Eloquent queries exclude soft-deleted records.
**Why it happens:** All 6 old models use SoftDeletes trait.
**How to avoid:** Use `Model::withTrashed()->chunk(...)` to include soft-deleted records. Preserve the `deleted_at` timestamp on the new Incident record.
**Warning signs:** Migrated incident count is lower than expected; some doc_numbers missing.

### Pitfall 4: Old Migration Files Still Referenced
**What goes wrong:** Deleting old migration files from the `database/migrations/` directory but leaving their entries in the `migrations` table. Future `php artisan migrate` calls may error.
**Why it happens:** Laravel tracks which migrations have run in the `migrations` table.
**How to avoid:** The drop-tables migration handles the schema changes. Old migration files can be safely deleted from the filesystem -- Laravel won't try to rerun them since they're already recorded as "ran" in the migrations table. If doing a fresh install, the old files won't exist but the drop migration will handle `dropIfExists`.
**Warning signs:** `php artisan migrate:status` shows orphaned entries.

### Pitfall 5: IncidentTypeSeeder Dependencies on Old Models
**What goes wrong:** The IncidentTypeSeeder references `Violation::VIOLATION_TYPES`, `Violation::VEHICLE_TYPES`, and `CctvRequest::CASE_TYPES` constants. Deleting those models breaks the seeder.
**Why it happens:** Phase 21 seeder was designed to reference existing constants for data consistency.
**How to avoid:** Before deleting old models, extract the constant arrays into the seeder itself (inline the values) or move them to a shared config/constant location.
**Warning signs:** `php artisan db:seed` fails after code removal.

### Pitfall 6: HandleInertiaRequests moduleCounts
**What goes wrong:** `HandleInertiaRequests` middleware has a `moduleCounts` shared prop that queries all 6 old models directly (CctvRequest::count(), Violation::where('has_ovr', true)->count(), etc.). Deleting old models breaks every page load.
**Why it happens:** Old sidebar counts query legacy models directly.
**How to avoid:** Remove the `moduleCounts` shared prop entirely. The dynamic sidebar already uses `incidentCounts` (which queries the unified Incident model). Also remove old model imports from the middleware.
**Warning signs:** 500 errors on every authenticated page after model deletion.

### Pitfall 7: TicketService syncIncidentStatus Legacy Branch
**What goes wrong:** `TicketService::syncIncidentStatus()` has an `else` branch handling non-Incident ticketable models (using CctvRequest's `remarks` field vs `notes`). After migration all ticketables are Incident, but the import of CctvRequest remains.
**Why it happens:** The service was written to handle both old and new models during transition.
**How to avoid:** Remove the else branch and CctvRequest import from TicketService after migration.
**Warning signs:** Unused code, but could cause confusion for future developers.

### Pitfall 8: IncidentController Still Uses Old IncidentService
**What goes wrong:** `IncidentController::store()` uses the old `IncidentService` which creates records in legacy tables. `IncidentController::create()` queries `Violation` and `Apprehension` models for enforcer names.
**Why it happens:** The old form entry path was preserved alongside the new dynamic path during transition.
**How to avoid:** Remove the old `store()` method and `IncidentService` entirely. Keep only `storeDynamic()` and `DynamicIncidentService`. Update `create()` to source enforcer names from Incident model or IncidentType config.
**Warning signs:** Old form still creates records in dropped tables.

### Pitfall 9: Gate 'create-incident' Still Uses Old Slugs
**What goes wrong:** `AppServiceProvider::registerGates()` defines a `create-incident` gate with hardcoded type slugs. After removal, this gate is unused but references old patterns.
**Why it happens:** Old form used this gate, new form uses `create-dynamic-incident`.
**How to avoid:** Remove the `create-incident` gate. Keep only `create-dynamic-incident`.
**Warning signs:** Dead code in AppServiceProvider.

### Pitfall 10: doc_number Column Size Mismatch
**What goes wrong:** Old tables have `doc_number` as `string(20)`, new `incidents` table has `string(30)`. No issue going from smaller to larger.
**Why it happens:** Unified table was designed with more headroom.
**How to avoid:** No action needed -- 30 > 20, all old doc_numbers fit. Just verify during dry-run.

## Code Examples

### Migration Command: Core Record Migration Logic

```php
// Suppress activity logging during migration
use Spatie\Activitylog\Models\Activity;

Activity::withoutLogs(function () {
    // Process each type
    $typeMap = $this->getTypeMap();

    foreach ($typeMap as $slug => $config) {
        $incidentType = IncidentType::where('slug', $slug)->firstOrFail();
        $oldModel = $config['model'];
        $oldToNew = []; // Track old_id => new_id mapping

        $oldModel::withTrashed()->chunk(200, function ($records) use ($incidentType, $config, &$oldToNew) {
            foreach ($records as $record) {
                // Idempotency check
                if (Incident::where('doc_number', $record->doc_number)->exists()) {
                    continue;
                }

                $incident = Incident::create([
                    'incident_type_id' => $incidentType->id,
                    'doc_number' => $record->doc_number,
                    'date' => $record->{$config['date_column']},
                    'time' => $record->time,
                    'location' => $record->location,
                    'barangay_id' => $record->barangay_id,
                    'operator_id' => $record->operator_id,
                    'notes' => $record->{$config['notes_column']},
                    'created_by' => $record->created_by,
                    'custom_fields' => $config['mapCustomFields']($record),
                    'created_at' => $record->created_at,
                    'updated_at' => $record->updated_at,
                    'deleted_at' => $record->deleted_at,
                ]);

                $oldToNew[$record->id] = $incident->id;
            }
        });

        // Update tickets, media, activity_log for this type
        $this->updateMorphReferences($config['morph_alias'], $oldToNew);
    }
});
```

### Media Update Logic

```php
private function updateMedia(string $oldMorphAlias, array $oldToNewIds, array $collectionMap): void
{
    foreach ($oldToNewIds as $oldId => $newId) {
        foreach ($collectionMap as $oldCollection => $newSlot) {
            DB::table('media')
                ->where('model_type', $oldMorphAlias)
                ->where('model_id', $oldId)
                ->where('collection_name', $oldCollection)
                ->update([
                    'model_type' => 'incident',
                    'model_id' => $newId,
                    'collection_name' => 'photos',
                    'custom_properties' => json_encode(
                        array_merge(
                            json_decode(DB::raw("custom_properties"), true) ?? [],
                            ['slot' => $newSlot]
                        )
                    ),
                ]);
        }
    }
}
```

Note: The custom_properties update needs careful handling -- read existing JSON, merge slot, write back. Use a per-row approach rather than bulk update to preserve existing custom properties.

### Verification Logic

```php
private function verify(): void
{
    $types = [
        'vio-ovr' => ['model' => Violation::class, 'filter' => fn($q) => $q->where('has_ovr', true)],
        'vio-no-ovr' => ['model' => Violation::class, 'filter' => fn($q) => $q->where('has_ovr', false)],
        'accident' => ['model' => Accident::class],
        'apprehension' => ['model' => Apprehension::class],
        'request' => ['model' => CctvRequest::class],
        'waste' => ['model' => WasteDisposal::class],
        'electrical' => ['model' => ElectricalIncident::class],
    ];

    foreach ($types as $slug => $config) {
        $incidentType = IncidentType::where('slug', $slug)->first();
        $oldQuery = $config['model']::withTrashed();
        if (isset($config['filter'])) {
            $oldQuery = $config['filter']($oldQuery);
        }
        $oldCount = $oldQuery->count();
        $newCount = Incident::withTrashed()
            ->where('incident_type_id', $incidentType->id)
            ->count();

        if ($oldCount !== $newCount) {
            $this->error("MISMATCH: {$slug} old={$oldCount} new={$newCount}");
        }
    }
}
```

## Complete Removal Inventory

### Files to DELETE

**Models (6):**
- `app/Models/Violation.php`
- `app/Models/Accident.php`
- `app/Models/Apprehension.php`
- `app/Models/CctvRequest.php`
- `app/Models/WasteDisposal.php`
- `app/Models/ElectricalIncident.php`

**Controllers (6):**
- `app/Http/Controllers/ViolationController.php`
- `app/Http/Controllers/AccidentController.php`
- `app/Http/Controllers/ApprehensionController.php`
- `app/Http/Controllers/CctvRequestController.php`
- `app/Http/Controllers/WasteDisposalController.php`
- `app/Http/Controllers/ElectricalIncidentController.php`

**Policies (6):**
- `app/Policies/ViolationPolicy.php`
- `app/Policies/AccidentPolicy.php`
- `app/Policies/ApprehensionPolicy.php`
- `app/Policies/CctvRequestPolicy.php`
- `app/Policies/WasteDisposalPolicy.php`
- `app/Policies/ElectricalIncidentPolicy.php`

**FormRequests (7):**
- `app/Http/Requests/CctvRequest/StoreCctvRequestRequest.php`
- `app/Http/Requests/CctvRequest/UpdateCctvRequestRequest.php`
- `app/Http/Requests/Violation/UpdateViolationRequest.php`
- `app/Http/Requests/Apprehension/UpdateApprehensionRequest.php`
- `app/Http/Requests/Accident/UpdateAccidentRequest.php`
- `app/Http/Requests/WasteDisposal/UpdateWasteDisposalRequest.php`
- `app/Http/Requests/ElectricalIncident/UpdateElectricalIncidentRequest.php`

**Enums (4) -- ONLY if not referenced elsewhere after cleanup:**
- `app/Enums/ViolationOutcome.php`
- `app/Enums/AccidentPartyType.php`
- `app/Enums/CctvRequestResult.php`
- `app/Enums/CctvRequestStatus.php`

**Factories (6):**
- `database/factories/ViolationFactory.php`
- `database/factories/AccidentFactory.php`
- `database/factories/ApprehensionFactory.php`
- `database/factories/CctvRequestFactory.php`
- `database/factories/WasteDisposalFactory.php`
- `database/factories/ElectricalIncidentFactory.php`

**Old Migration Files (8):**
- `database/migrations/0001_01_01_000010_create_cctv_requests_table.php`
- `database/migrations/0001_01_01_000011_create_violations_table.php`
- `database/migrations/0001_01_01_000012_create_apprehensions_table.php`
- `database/migrations/0001_01_01_000013_create_accidents_table.php`
- `database/migrations/0001_01_01_000014_create_waste_disposals_table.php`
- `database/migrations/0001_01_01_000015_create_electrical_incidents_table.php`
- `database/migrations/2026_03_08_000001_add_unified_form_columns.php`
- `database/migrations/2026_03_08_191030_make_barangay_id_nullable_on_violations_table.php`

**Vue TypeField Components (7):**
- `resources/js/components/IncidentForm/TypeFields/AccidentFields.vue`
- `resources/js/components/IncidentForm/TypeFields/ApprehensionFields.vue`
- `resources/js/components/IncidentForm/TypeFields/ElectricalFields.vue`
- `resources/js/components/IncidentForm/TypeFields/RequestFields.vue`
- `resources/js/components/IncidentForm/TypeFields/ViolationOvrFields.vue`
- `resources/js/components/IncidentForm/TypeFields/ViolationNoOvrFields.vue`
- `resources/js/components/IncidentForm/TypeFields/WasteFields.vue`

**Vue Module Pages (6, keep reports):**
- `resources/js/pages/modules/violations/Index.vue`
- `resources/js/pages/modules/accidents/Index.vue`
- `resources/js/pages/modules/apprehensions/Index.vue`
- `resources/js/pages/modules/cctv-requests/Index.vue`
- `resources/js/pages/modules/waste-disposals/Index.vue`
- `resources/js/pages/modules/electrical-incidents/Index.vue`

**Old Tests (12):**
- `tests/Feature/ViolationTest.php`
- `tests/Feature/AccidentTest.php`
- `tests/Feature/ApprehensionTest.php`
- `tests/Feature/CctvRequestTest.php`
- `tests/Feature/ElectricalIncidentTest.php`
- `tests/Feature/WasteDisposalTest.php`
- `tests/Feature/ViolationExportTest.php`
- `tests/Feature/AccidentExportTest.php`
- `tests/Feature/ApprehensionExportTest.php`
- `tests/Feature/CctvRequestExportTest.php`
- `tests/Feature/WasteDisposalExportTest.php`
- `tests/Feature/ElectricalIncidentExportTest.php`

### Files to MODIFY

**`app/Providers/AppServiceProvider.php`:**
- Remove 6 legacy morph aliases from `configureMorphMap()`
- Remove `create-incident` gate (keep `create-dynamic-incident`)

**`app/Http/Middleware/HandleInertiaRequests.php`:**
- Remove `moduleCounts` shared prop and all old model imports
- Remove imports: Violation, Accident, Apprehension, CctvRequest, WasteDisposal, ElectricalIncident

**`app/Services/IncidentService.php`:**
- Delete entire file (replaced by DynamicIncidentService)

**`app/Http/Requests/Incident/StoreIncidentRequest.php`:**
- Delete entire file (replaced by StoreDynamicIncidentRequest)

**`app/Http/Controllers/IncidentController.php`:**
- Remove `store()` method and old IncidentService dependency
- Remove `getAllowedTypes()` method
- Remove old model imports (Violation, Apprehension, CctvRequest)
- Update `create()` to source enforcer names from Incident model instead of old models

**`app/Services/TicketService.php`:**
- Remove CctvRequest import
- Simplify `syncIncidentStatus()` -- remove else branch for non-Incident models

**`database/factories/TicketFactory.php`:**
- Change default `ticketable_type` from 'violation' to 'incident'
- Change `ticketable_id` from `Violation::factory()` to `Incident::factory()`

**`database/seeders/DatabaseSeeder.php`:**
- Remove `DemoDataSeeder::class` call (seeds old models)

**`database/seeders/IncidentTypeSeeder.php`:**
- Inline `Violation::VIOLATION_TYPES`, `Violation::VEHICLE_TYPES`, `CctvRequest::CASE_TYPES` constants (replace model references with literal arrays)
- Remove old model imports

**`database/seeders/DemoDataSeeder.php`:**
- Either delete or rewrite to seed Incident model instead (user decision in planning)

**`database/seeders/CctvAccom2025Seeder.php`:**
- Either delete or rewrite to seed Incident model instead (user decision in planning)

**`routes/web.php`:**
- Remove all old module routes (cctv-requests.*, violations.*, accidents.*, apprehensions.*, waste-disposals.*, electrical-incidents.*)
- Remove old controller imports

**Tests referencing old models that remain after deletion:**
- `tests/Feature/OwnershipEnforcementTest.php` -- may reference old models
- `tests/Feature/RecordDeletionTest.php` -- may reference old models
- `tests/Feature/IncidentTest.php` -- may reference old models
- `tests/Feature/ViewerAccessTest.php` -- may reference old models
- `tests/Feature/TicketServiceTest.php` -- references old models for ticket creation
- `tests/Feature/TicketControllerTest.php` -- may reference old morph types

**`database/migrations/2026_03_08_000001_add_soft_deletes_to_all_models.php`:**
- Can be deleted since the tables it modified will be dropped

**`database/migrations/2026_03_16_183111_update_morph_types_in_spatie_tables.php`:**
- Can be kept (harmless) or noted as legacy

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| 7 separate model classes with typed columns | Single Incident model with JSON custom_fields | Phase 21 (v3.0) | All new records use unified model |
| Named media collections per model | Single 'photos' collection with slot custom property | Phase 21 (v3.0) | Simpler media management |
| 7 hardcoded TypeField Vue components | Dynamic field rendering from field_schema | Phase 24 (v3.0) | No component per type needed |
| Module-specific sidebar with hardcoded counts | Dynamic sidebar from database categories/types | Phase 25 (v3.0) | Self-updating navigation |
| Per-module export classes (7 files) | DynamicIncidentReportExport (1 file) | Phase 26 (v3.0) | Works for any type |

## Open Questions

1. **DemoDataSeeder and CctvAccom2025Seeder disposition**
   - What we know: Both seeders create records in old tables. CctvAccom2025Seeder contains real historical data from Excel import.
   - What's unclear: Should these be rewritten to seed the unified Incident model, or simply deleted?
   - Recommendation: Delete DemoDataSeeder (demo data). Rewrite CctvAccom2025Seeder to seed Incident model if it's needed for fresh database setup; otherwise delete (the Artisan migration command handles existing data).

2. **IncidentController.create() enforcer names source**
   - What we know: Currently queries `Violation::whereNotNull('enforcer_name')` and `Apprehension::whereNotNull('ctpmo_name')` for combobox options.
   - What's unclear: After migration, where do enforcer names come from?
   - Recommendation: Query `Incident` model instead -- filter by incident_type_id for vio-ovr/apprehension types, extract from custom_fields JSON. Or use distinct values from custom_fields.

3. **Remaining tests that reference old models**
   - What we know: Tests like OwnershipEnforcementTest, RecordDeletionTest, ViewerAccessTest, IncidentTest, TicketServiceTest may use old model factories.
   - What's unclear: Which can be deleted vs updated to use Incident model.
   - Recommendation: Audit each test file during implementation. Tests that test generic patterns (ownership, deletion) should be updated to use Incident. Tests that are module-specific should be deleted.

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | `phpunit.xml` |
| Quick run command | `php artisan test --compact --filter=MigrateIncidents` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| MIG-01 | Historical data migrated to unified incidents table | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| MIG-01 | Idempotent re-run skips existing records | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| MIG-01 | Dry-run reports counts without changing data | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| MIG-01 | Per-type filter works correctly | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| MIG-01 | Soft-deleted records are preserved | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| MIG-02 | Ticket morph references updated correctly | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| MIG-03 | Media records transferred with correct slot property | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| MIG-01 | Verification reports count mismatches | feature | `php artisan test --compact --filter=MigrateIncidentsCommandTest` | Wave 0 |
| POST | Full test suite passes after code removal | feature | `php artisan test --compact` | Existing |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=MigrateIncidentsCommandTest`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/MigrateIncidentsCommandTest.php` -- covers MIG-01, MIG-02, MIG-03
- [ ] Framework install: none needed -- Pest already configured

## Sources

### Primary (HIGH confidence)
- Direct codebase inspection of all 6 old models, their migrations, controllers, and the unified Incident model
- `database/seeders/IncidentTypeSeeder.php` -- authoritative field_schema mapping
- `app/Providers/AppServiceProvider.php` -- current morph map
- `app/Http/Middleware/HandleInertiaRequests.php` -- old model references to clean up
- `app/Services/IncidentService.php` -- old column mapping logic (confirms field mapping)
- `routes/web.php` -- complete route inventory

### Secondary (MEDIUM confidence)
- Spatie MediaLibrary and ActivityLog behavior during migrations -- based on established patterns from prior phases

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH -- no new dependencies, all existing project packages
- Architecture: HIGH -- field mappings verified against both old model columns and IncidentTypeSeeder field_schema; all mappings cross-referenced
- Pitfalls: HIGH -- derived from actual codebase inspection, every reference to old models traced
- Code removal inventory: HIGH -- comprehensive grep/glob search of all old model references

**Research date:** 2026-03-19
**Valid until:** 2026-04-19 (stable -- internal migration, no external API dependencies)
