---
phase: 17
slug: incident-form-extension
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-16
---

# Phase 17 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4.x (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=IncidentTest` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=IncidentTest`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 17-01-01 | 01 | 1 | TKTC-01 | feature | `php artisan test --compact --filter=IncidentTest` | ✅ | ⬜ pending |
| 17-01-02 | 01 | 1 | TKTC-01 | feature | `php artisan test --compact --filter=IncidentTest` | ✅ | ⬜ pending |
| 17-02-01 | 02 | 1 | TKTC-01 | feature | `php artisan test --compact --filter=IncidentTest` | ✅ | ⬜ pending |
| 17-02-02 | 02 | 1 | TKTC-01 | feature | `php artisan test --compact --filter=IncidentTest` | ✅ | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

Existing infrastructure covers all phase requirements. `tests/Feature/IncidentTest.php` already has 12 tests with `validIncidentData()` helper — extend for ticket creation tests.

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Reporter fields visible in form | TKTC-01 | Vue component rendering | Open /incidents/create, verify reporter section appears in Step 2 |
| Reporter section in review step | TKTC-01 | Vue component rendering | Fill reporter fields, advance to Step 5, verify fields shown |
| Flash message shows tracking number | TKTC-01 | End-to-end browser check | Submit incident with reporter info, verify flash contains NVT-XXXXXX |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
