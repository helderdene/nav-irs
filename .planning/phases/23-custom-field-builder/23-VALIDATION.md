---
phase: 23
slug: custom-field-builder
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-18
---

# Phase 23 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4.x (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=FieldBuilder` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=FieldBuilder`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 23-01-01 | 01 | 1 | FIELD-01 | feature | `php artisan test --compact --filter=FieldBuilder` | ❌ W0 | ⬜ pending |
| 23-01-02 | 01 | 1 | FIELD-02 | feature | `php artisan test --compact --filter=FieldBuilder` | ❌ W0 | ⬜ pending |
| 23-01-03 | 01 | 1 | FIELD-03 | feature | `php artisan test --compact --filter=FieldBuilder` | ❌ W0 | ⬜ pending |
| 23-01-04 | 01 | 1 | FIELD-04 | feature | `php artisan test --compact --filter=FieldBuilder` | ❌ W0 | ⬜ pending |
| 23-01-05 | 01 | 1 | FIELD-05 | feature | `php artisan test --compact --filter=FieldBuilder` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/Admin/FieldBuilderTest.php` — stubs for FIELD-01 through FIELD-05
- [ ] Test factories for IncidentType and IncidentCategory already exist

*Existing Pest infrastructure covers framework needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Drag-and-drop reorder visual | FIELD-04 | Browser interaction required | Open field builder, drag field handle, verify order updates visually and persists on reload |
| Dialog animation transitions | N/A | Visual smoothness | Open add/edit dialog, verify smooth animated transition of type-specific sections |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
