---
phase: 27-data-migration-cleanup
plan: 01
subsystem: database
tags: [artisan-command, data-migration, morph-map, spatie-media, activity-log, pest]

requires:
  - phase: 21-dynamic-incident-model
    provides: unified Incident model with JSON custom_fields and IncidentType with field_schema
  - phase: 26-service-layer-adaptation
    provides: ticket morph references and dynamic incident service
provides:
  - migrate:incidents Artisan command for legacy-to-unified data migration
  - Pest tests proving MIG-01, MIG-02, MIG-03 requirements
affects: [27-02-legacy-table-drop, 27-03-code-removal]

tech-stack:
  added: []
  patterns: [chunk-based migration with old-to-new ID mapping, Activity::withoutLogs for event suppression, getRawOriginal for enum-cast columns]

key-files:
  created:
    - app/Console/Commands/MigrateIncidents.php
    - tests/Feature/MigrateIncidentsCommandTest.php
  modified: []

key-decisions:
  - "Activity facade (Spatie\\Activitylog\\Facades\\Activity) for withoutLogs, not Activity model class"
  - "Manual timestamp assignment with timestamps=false on model save instead of withoutTimestamps wrapper"
  - "Per-row media custom_properties update preserving existing properties via JSON decode/merge/encode"
  - "vehicles_involved stored as string in custom_fields (matches text column type in legacy table)"

patterns-established:
  - "Chunk-based migration: 200 records per chunk with old-to-new ID mapping array for morph updates"
  - "Idempotency by doc_number: skip existing records on rerun"
  - "getTypeConfigs() method returning typed config arrays with closures for per-type behavior"

requirements-completed: [MIG-01, MIG-02, MIG-03]

duration: 8min
completed: 2026-03-19
---

# Phase 27 Plan 01: Data Migration Command Summary

**migrate:incidents Artisan command migrating 7 legacy incident tables to unified Incident model with ticket morph, media transfer, and activity log updates**

## Performance

- **Duration:** 8 min
- **Started:** 2026-03-18T17:39:52Z
- **Completed:** 2026-03-18T17:48:00Z
- **Tasks:** 1 (TDD: RED + GREEN)
- **Files modified:** 2

## Accomplishments
- Built `php artisan migrate:incidents` command handling all 7 legacy types (vio-ovr, vio-no-ovr, accident, apprehension, request, waste, electrical)
- Dry-run mode, per-type filtering, idempotent reruns, soft-delete preservation all working
- Ticket morph references, media records (with slot custom property), and activity_log entries all updated within single transaction
- 17 Pest tests covering all behaviors with 94 assertions passing

## Task Commits

Each task was committed atomically:

1. **Task 1 RED: Failing tests** - `c1e4658` (test)
2. **Task 1 GREEN: Command implementation** - `c96e477` (feat)

_TDD task with RED and GREEN phases._

## Files Created/Modified
- `app/Console/Commands/MigrateIncidents.php` - Artisan command (431 lines) with type config mapping, chunked migration, morph updates, verification
- `tests/Feature/MigrateIncidentsCommandTest.php` - 17 Pest tests (370 lines) covering all 7 types, dry-run, idempotency, morph/media/activity updates

## Decisions Made
- Used `Spatie\Activitylog\Facades\Activity::withoutLogs()` instead of model-level `withoutEvents()` -- preserves other model events while suppressing only activity logging during migration
- Set `$incident->timestamps = false` before save to preserve original created_at/updated_at from legacy records
- vehicles_involved stored as string in custom_fields because the legacy accidents table uses a `text` column, not integer

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed Activity::withoutLogs import**
- **Found during:** Task 1 GREEN phase
- **Issue:** Plan referenced `Spatie\Activitylog\Models\Activity` for `withoutLogs()`, but the method is on `Spatie\Activitylog\Facades\Activity` (the facade delegates to ActivityLogger)
- **Fix:** Changed import from `Spatie\Activitylog\Models\Activity` to `Spatie\Activitylog\Facades\Activity`
- **Files modified:** app/Console/Commands/MigrateIncidents.php
- **Verification:** All 17 tests pass
- **Committed in:** c96e477 (part of GREEN phase commit)

**2. [Rule 1 - Bug] Fixed vehicles_involved type assertion**
- **Found during:** Task 1 GREEN phase
- **Issue:** Test asserted `->toBe(3)` (integer) but accidents.vehicles_involved is a `text` column, stored as string '3' in custom_fields JSON
- **Fix:** Changed assertion to `->toBe('3')` (string)
- **Files modified:** tests/Feature/MigrateIncidentsCommandTest.php
- **Verification:** Test passes
- **Committed in:** c96e477 (part of GREEN phase commit)

---

**Total deviations:** 2 auto-fixed (2 bugs)
**Impact on plan:** Both fixes necessary for correctness. No scope creep.

## Issues Encountered
None beyond the auto-fixed deviations above.

## User Setup Required
None - no external service configuration required.

## Next Phase Readiness
- Migration command ready for production use on live database
- Dry-run shows 93 legacy records across 7 types ready to migrate (4 already migrated)
- Next plan (27-02) can safely add drop-tables migration after data is migrated
- Code removal (27-03) can proceed after tables are dropped

## Self-Check: PASSED

- All created files exist on disk
- All commit hashes verified in git log
- 17 tests pass with 94 assertions

---
*Phase: 27-data-migration-cleanup*
*Completed: 2026-03-19*
