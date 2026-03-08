---
phase: 5
slug: unified-incident-entry-form
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 5 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Incident` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Incident`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 05-01-01 | 01 | 1 | UNIF-07, UNIF-08, UNIF-09 | feature | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |
| 05-01-02 | 01 | 1 | UNIF-02 | feature | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |
| 05-01-03 | 01 | 1 | UNIF-04, UNIF-05 | feature | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |
| 05-01-04 | 01 | 1 | UNIF-10 | feature | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |
| 05-02-01 | 02 | 2 | UNIF-01, UNIF-03 | manual-only | N/A | N/A | ⬜ pending |
| 05-02-02 | 02 | 2 | UNIF-06 | feature | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |
| 05-02-03 | 02 | 2 | UNIF-11 | manual-only | N/A | N/A | ⬜ pending |
| 05-02-04 | 02 | 2 | UNIF-13 | feature | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |
| 05-03-01 | 03 | 2 | UNIF-01, UNIF-12 | manual-only | N/A | N/A | ⬜ pending |
| 05-03-02 | 03 | 2 | UNIF-10 | feature | `php artisan test --compact --filter=IncidentTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/IncidentTest.php` — stubs for UNIF-01 through UNIF-10, UNIF-13
- [ ] Migration for missing columns (`time`, `notes`) on module tables
- [ ] Update model `$fillable` arrays with new columns
- [ ] Add `HasMedia`/`InteractsWithMedia` to CctvRequest model

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| FAB button renders on all authenticated pages | UNIF-01 | Layout component, needs browser verification | Navigate dashboard + module pages, verify FAB visible |
| Ctrl/Cmd+N shortcut opens form | UNIF-12 | Browser keyboard event | Press Ctrl+N on any page, verify navigation to /incidents/create |
| Type change preserves shared fields, clears type-specific | UNIF-11 | Frontend-only state management | Select type, fill fields, switch type, verify shared fields kept |
| 5-step wizard navigation with slide-fade transitions | UNIF-03 | Visual/interaction verification | Step through all 5 steps, verify back/next, stepper clicks |
| Step-level inline validation | UNIF-13 | Partial — field-level validation visual | Leave required fields empty, click Next, verify inline errors |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
