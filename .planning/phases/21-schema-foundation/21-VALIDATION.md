---
phase: 21
slug: schema-foundation
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-18
---

# Phase 21 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=IncidentCategory` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter={relevant_model}`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 21-01-01 | 01 | 1 | MIG-04 | unit | `php artisan test --compact --filter=IncidentCategoryTest` | ❌ W0 | ⬜ pending |
| 21-01-02 | 01 | 1 | MIG-04 | unit | `php artisan test --compact --filter=IncidentTypeTest` | ❌ W0 | ⬜ pending |
| 21-01-03 | 01 | 1 | MIG-04 | unit | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |
| 21-02-01 | 02 | 2 | MIG-04 | feature | `php artisan test --compact --filter=IncidentTypeSeederTest` | ❌ W0 | ⬜ pending |
| 21-03-01 | 03 | 2 | MIG-04 | unit | `php artisan test --compact --filter=DocumentNumberServiceTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/Models/IncidentCategoryTest.php` — stubs for model, migration, relationships
- [ ] `tests/Feature/Models/IncidentTypeTest.php` — stubs for model, migration, field_schema validation
- [ ] `tests/Feature/Models/IncidentTest.php` — stubs for model, migration, relationships, custom_fields
- [ ] `tests/Feature/Seeders/IncidentTypeSeederTest.php` — stubs for seeder verification
- [ ] `tests/Feature/Services/DocumentNumberServiceTest.php` — stubs for generateForType()

*Existing test infrastructure (Pest 4) covers framework needs. Only test files for new models needed.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| field_schema expressiveness | MIG-04 | Requires human judgment on schema completeness | Review each seeded type's field_schema against original model fields |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
