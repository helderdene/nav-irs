---
phase: 27
slug: data-migration-cleanup
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-19
---

# Phase 27 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=MigrateIncidents` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=MigrateIncidents`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 27-01-01 | 01 | 1 | MIG-01 | feature | `php artisan test --compact --filter=MigrateIncidents` | ❌ W0 | ⬜ pending |
| 27-01-02 | 01 | 1 | MIG-02 | feature | `php artisan test --compact --filter=MigrateIncidents` | ❌ W0 | ⬜ pending |
| 27-01-03 | 01 | 1 | MIG-03 | feature | `php artisan test --compact --filter=MigrateIncidents` | ❌ W0 | ⬜ pending |
| 27-02-01 | 02 | 2 | MIG-01 | feature | `php artisan test --compact` | ✅ | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/MigrateIncidentsCommandTest.php` — stubs for MIG-01, MIG-02, MIG-03
- [ ] Test fixtures: old model factory records for all 7 types with media, tickets, and activity logs

*Existing Pest infrastructure covers test framework needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Photos display on migrated incident detail views | MIG-03 | Visual rendering in browser | Navigate to migrated incident, verify all photos load with correct slot labels |
| Ticket detail pages display correctly for migrated incidents | MIG-02 | Visual rendering in browser | Open ticket for migrated incident, verify incident details section renders |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
