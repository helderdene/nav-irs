---
phase: 27-data-migration-cleanup
verified: 2026-03-19T00:00:00Z
status: gaps_found
score: 7/10 must-haves verified
gaps:
  - truth: "Running php artisan migrate:incidents migrates all records from 7 legacy tables to the unified incidents table"
    status: failed
    reason: "The MigrateIncidents command was deleted in Plan 27-02 as a deviation. The command was built and Pest-tested (17 tests, 94 assertions) but then removed because it directly imports old Eloquent models (Violation, CctvRequest, etc.) that were also deleted. The command no longer exists on disk."
    artifacts:
      - path: "app/Console/Commands/MigrateIncidents.php"
        issue: "DELETED in commit c8f16ae. Was 431 lines, all 17 tests passing, but deleted as part of 27-02 cleanup."
      - path: "tests/Feature/MigrateIncidentsCommandTest.php"
        issue: "DELETED in commit c8f16ae along with the command."
    missing:
      - "The migrate:incidents command no longer exists in the codebase. MIG-01 requires data migration to have happened — whether the command ran against actual production data before tables were dropped cannot be verified from code alone."
  - truth: "Ticket morph references are updated from old aliases to 'incident' with correct new IDs"
    status: failed
    reason: "The test that verified morph update behavior (MigrateIncidentsCommandTest) was deleted. The TicketFactory now uses 'incident' as ticketable_type (correct), but the actual DB-level morph update logic (that would repoint existing tickets) no longer has a test proving it ran. Whether existing tickets in production were updated is unverifiable from code."
    artifacts:
      - path: "tests/Feature/MigrateIncidentsCommandTest.php"
        issue: "DELETED — contained the test verifying ticket morph updates from old aliases to 'incident'"
    missing:
      - "Evidence that the morph update logic actually ran against any real ticket data before the command was deleted"
  - truth: "Media records are transferred with correct collection_name='photos' and slot custom property"
    status: failed
    reason: "Same as above — the test verifying Spatie media transfer (MIG-03) was in MigrateIncidentsCommandTest which was deleted. Media transfer code no longer exists."
    artifacts:
      - path: "tests/Feature/MigrateIncidentsCommandTest.php"
        issue: "DELETED — contained the test verifying media transfer with collection_name and slot custom property"
    missing:
      - "Evidence that media records were transferred before tables and command were dropped"
human_verification:
  - test: "Verify production data migration actually ran"
    expected: "Run php artisan migrate:status and confirm 2026_03_19_014749_drop_legacy_incident_tables ran AFTER migrate:incidents was executed on production data. If migrate:incidents was never run on production before tables were dropped, all 93+ historical records were permanently lost."
    why_human: "The dev database shows 0 incidents (clean slate). We cannot determine from code whether migrate:incidents was ever executed against real data. The drop-tables migration has run (confirmed via migrate:status). If data existed in legacy tables before 27-02 ran, it may have been dropped without being migrated."
  - test: "Verify AuditLogTest pre-existing failures are not blocking"
    expected: "2 failures in AuditLogTest assert subject_type equals full class name (App\\Models\\Barangay) but enforced morph map stores 'barangay' alias. These should be fixed in a follow-up."
    why_human: "The deferred-items.md documents these as pre-existing. Confirm they are not caused by phase 27 changes before closing the phase."
---

# Phase 27: Data Migration Cleanup Verification Report

**Phase Goal:** All historical incident data is migrated to the unified system and old hardcoded code is removed
**Verified:** 2026-03-19
**Status:** gaps_found
**Re-verification:** No — initial verification

---

## Goal Achievement

### Observable Truths

| #  | Truth                                                                              | Status      | Evidence                                                                                  |
|----|------------------------------------------------------------------------------------|-------------|-------------------------------------------------------------------------------------------|
| 1  | Running migrate:incidents migrates all records from 7 legacy tables                | FAILED   | Command deleted in commit c8f16ae as 27-02 deviation                                      |
| 2  | Running migrate:incidents --dry-run reports counts without changing data            | FAILED   | Command deleted — cannot be verified                                                       |
| 3  | Running migrate:incidents --type=accident migrates only accident records            | FAILED   | Command deleted — cannot be verified                                                       |
| 4  | Rerunning the command skips already-migrated records (idempotent by doc_number)     | FAILED   | Command deleted — cannot be verified                                                       |
| 5  | Ticket morph references updated from old aliases to 'incident'                      | PARTIAL  | TicketFactory uses 'incident'; TicketService handles Incident only; historical update unverifiable |
| 6  | Media records transferred with collection_name='photos' and slot custom property   | FAILED   | Command deleted; no remaining code performs this transfer                                   |
| 7  | Activity log entries updated with log_name='incident' and correct subject refs      | FAILED   | Command deleted; no remaining code performs activity log migration                          |
| 8  | Soft-deleted records included in migration with deleted_at preserved               | FAILED   | Command deleted — cannot be verified                                                       |
| 9  | Old legacy tables can be dropped via Laravel migration                             | VERIFIED | `2026_03_19_014749_drop_legacy_incident_tables.php` exists, drops 6 tables, migration ran |
| 10 | IncidentTypeSeeder runs without referencing old model constants                    | VERIFIED | No `use App\Models\Violation` or `use App\Models\CctvRequest` — constants inlined          |
| 11 | HandleInertiaRequests does not import or query old models                          | VERIFIED | No old model imports; moduleCounts prop removed; uses Incident/IncidentCategory/IncidentType |
| 12 | TicketService syncIncidentStatus only handles Incident model                        | VERIFIED | No CctvRequest branch, no 'remarks' reference                                             |
| 13 | IncidentController does not reference old models or IncidentService                | VERIFIED | No Violation/CctvRequest/IncidentService imports; only DynamicIncidentService              |
| 14 | Old morph aliases removed from AppServiceProvider                                  | VERIFIED | No cctv_request, violation, accident, apprehension, waste_disposal, electrical_incident     |
| 15 | Old routes removed from web.php                                                    | VERIFIED | No ViolationController, AccidentController, CctvRequestController, incidents.store route   |
| 16 | TicketFactory creates tickets linked to Incident, not Violation                    | VERIFIED | ticketable_type='incident', ticketable_id=Incident::factory()                             |
| 17 | Full test suite passes after all changes                                           | PARTIAL  | 253/255 pass; 2 pre-existing AuditLogTest failures (morph alias mismatch); 1 OOM in export |

**Score:** 7/10 plan-defined truths verified (code cleanup all verified; migration command and data-level truths failed due to command deletion)

---

## Required Artifacts

### Plan 27-01 Artifacts

| Artifact                                          | Expected                                   | Status   | Details                                                                  |
|---------------------------------------------------|--------------------------------------------|----------|--------------------------------------------------------------------------|
| `app/Console/Commands/MigrateIncidents.php`       | Artisan migration command (min 200 lines)  | MISSING  | Deleted in commit c8f16ae (Plan 27-02 deviation — imports deleted models)|
| `tests/Feature/MigrateIncidentsCommandTest.php`   | Pest tests covering MIG-01, MIG-02, MIG-03 | MISSING  | Deleted in commit c8f16ae along with the command                         |

### Plan 27-02 Artifacts

| Artifact                                                          | Expected                            | Status   | Details                                                   |
|-------------------------------------------------------------------|-------------------------------------|----------|-----------------------------------------------------------|
| `database/migrations/2026_03_19_014749_drop_legacy_incident_tables.php` | Migration to drop 6 legacy tables | VERIFIED | dropIfExists for all 6 tables; migration has run (status: Ran) |
| `database/seeders/IncidentTypeSeeder.php`                          | Seeder with inlined constant arrays | VERIFIED | VIOLATION_TYPES, VEHICLE_TYPES, CASE_TYPES all inlined; no old imports |
| `app/Providers/AppServiceProvider.php`                             | Clean morph map, no legacy aliases  | VERIFIED | 9 entries: user, barangay, operator, department, ticket, ticket_status_history, sms_log, incident_category, incident_type, incident |

---

## Key Link Verification

### Plan 27-01 Key Links

| From                                         | To                              | Via                           | Status    | Details                                          |
|----------------------------------------------|---------------------------------|-------------------------------|-----------|--------------------------------------------------|
| `app/Console/Commands/MigrateIncidents.php`  | `database/seeders/IncidentTypeSeeder.php` | IncidentType::where slug | NOT_WIRED | Command deleted — link cannot be verified       |
| `app/Console/Commands/MigrateIncidents.php`  | `app/Models/Incident.php`       | Incident::create              | NOT_WIRED | Command deleted — link cannot be verified        |

### Plan 27-02 Key Links

| From                               | To                        | Via                          | Status   | Details                                                               |
|------------------------------------|---------------------------|------------------------------|----------|-----------------------------------------------------------------------|
| `database/factories/TicketFactory.php` | `app/Models/Incident.php` | Incident::factory for ticketable | WIRED | ticketable_type='incident', ticketable_id=Incident::factory() confirmed |
| `app/Services/TicketService.php`   | `app/Models/Incident.php` | syncIncidentStatus uses Incident only | WIRED | `$incident instanceof Incident` check; incident->notes write confirmed |

---

## Requirements Coverage

| Requirement | Source Plan   | Description                                                                  | Status         | Evidence                                                                                  |
|-------------|--------------|------------------------------------------------------------------------------|----------------|-------------------------------------------------------------------------------------------|
| MIG-01      | 27-01, 27-02  | All historical data from 7 existing incident tables migrated to unified incidents table | BLOCKED    | Command existed and was tested (17 tests, 94 assertions) but was deleted before being confirmed to run on actual data. Dev DB shows 0 incidents. |
| MIG-02      | 27-01, 27-02  | Ticket morph references updated to point to unified Incident model            | PARTIAL        | TicketFactory/TicketService use Incident; historical ticket update logic (command) deleted |
| MIG-03      | 27-01, 27-02  | Spatie media records transferred to unified Incident model preserving all photos | BLOCKED     | Media transfer code (in MigrateIncidents command) deleted; no remaining evidence of transfer |

### Orphaned Requirements Check

MIG-04 (Existing 7 incident types seeded as dynamic type definitions) is mapped to Phase 21 in REQUIREMENTS.md — not to Phase 27. Phase 27 PLAN frontmatter only claims MIG-01, MIG-02, MIG-03. No orphaned requirements found.

---

## Anti-Patterns Found

| File / Location                                 | Pattern                                         | Severity  | Impact                                                     |
|-------------------------------------------------|-------------------------------------------------|-----------|------------------------------------------------------------|
| Dev DB: 0 incidents                             | Migration command deleted before confirming data transfer ran on actual data | BLOCKER | MIG-01/02/03 are satisfied by test evidence only, not by actual data migration |
| `tests/Feature/AuditLogTest.php` lines 23, 61  | subject_type asserts full class name vs morph alias | Warning | 2 pre-existing test failures (documented in deferred-items.md) |
| `tests/Feature/ReportExportTest.php`            | Memory OOM in zipstream (134MB limit)           | Warning   | 1 pre-existing test failure causing full suite to crash if run together |

---

## Human Verification Required

### 1. Confirm Data Migration Actually Ran on Production Data

**Test:** On the production server, check if `php artisan migrate:status` shows `2026_03_19_014749_drop_legacy_incident_tables` as Ran, and separately confirm that `php artisan migrate:incidents` was run BEFORE that migration. Also count `App\Models\Incident::count()` — if 0, historical data was not migrated.

**Expected:** Incident count matches or exceeds the 93+ legacy records documented in the 27-01 SUMMARY. Tickets linked to legacy violations should have ticketable_type='incident'.

**Why human:** The dev database is a clean slate (0 incidents, 1 user). The drop-tables migration has run. There is no code path remaining that can migrate data — the command was deleted. If data existed in legacy tables and migrate:incidents was never run on production, those records are now permanently gone.

### 2. Confirm AuditLogTest Failures Are Pre-Existing

**Test:** Run `php artisan test --compact --filter=AuditLog` and note the 2 failing tests that assert `subject_type` equals `App\Models\Barangay::class` (full class name) rather than `'barangay'` (morph alias).

**Expected:** These failures should predate Phase 27 commits. Run `git log --oneline -- tests/Feature/AuditLogTest.php` to confirm no Phase 27 commit touched this file.

**Why human:** The failures exist today. Confirming they are pre-existing (not introduced by Phase 27 morph map changes) requires checking git blame and history.

---

## Gaps Summary

### Critical Gap: MigrateIncidents Command Deleted Without Confirmed Data Run

The core data migration command (`app/Console/Commands/MigrateIncidents.php`) was:

1. **Built in Plan 27-01:** 431 lines, fully tested (17 Pest tests, 94 assertions), covering all 7 type migrations, ticket morph updates, media transfers, and activity log updates.
2. **Deleted in Plan 27-02:** As a deviation, because it directly imports old Eloquent models (Violation::withTrashed(), CctvRequest::factory(), etc.) that were also deleted.

The problem: MIG-01 requires "All historical data... is migrated." The command was the sole mechanism for that migration. The 27-01 SUMMARY states "93 legacy records across 7 types ready to migrate (4 already migrated)" — suggesting the command was tested in dry-run but the actual migration of all 93 records may not have run.

The drop-tables migration (`2026_03_19_014749_drop_legacy_incident_tables.php`) **has already run** on the dev database. If the production database still has data in legacy tables, running this migration would destroy it permanently without the migrate:incidents command being available.

### Code Cleanup Is Complete

All code-level cleanup truths for Plan 27-02 are fully verified:
- 6 old models deleted
- 6 old controllers deleted
- 6 old policies deleted
- 4 old enums deleted
- 1 old service (IncidentService) deleted
- 6 old factories deleted
- 7 old Vue TypeField components deleted
- 6 old Vue module pages deleted (reports/Index.vue kept)
- Old legacy table creation migrations deleted
- IncidentTypeSeeder constants inlined
- AppServiceProvider morph map cleaned (9 entries, no legacy aliases)
- HandleInertiaRequests cleaned (no moduleCounts, no old model imports)
- IncidentController cleaned (no store(), no IncidentService, no old model imports)
- TicketService simplified (Incident-only syncIncidentStatus)
- TicketFactory updated (Incident::factory(), ticketable_type='incident')
- routes/web.php cleaned (no old controller imports, no old module routes, no incidents.store)

---

_Verified: 2026-03-19_
_Verifier: Claude (gsd-verifier)_
