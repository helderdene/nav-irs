---
phase: 22
slug: category-type-admin
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-18
---

# Phase 22 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Category` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Category`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 22-01-01 | 01 | 1 | CAT-01 | feature | `php artisan test --compact --filter=CategoryController` | ❌ W0 | ⬜ pending |
| 22-01-02 | 01 | 1 | CAT-02 | feature | `php artisan test --compact --filter=CategoryController` | ❌ W0 | ⬜ pending |
| 22-01-03 | 01 | 1 | CAT-03 | feature | `php artisan test --compact --filter=CategoryReorder` | ❌ W0 | ⬜ pending |
| 22-02-01 | 02 | 1 | TYPE-01 | feature | `php artisan test --compact --filter=IncidentTypeController` | ❌ W0 | ⬜ pending |
| 22-02-02 | 02 | 1 | TYPE-02 | feature | `php artisan test --compact --filter=IncidentTypeController` | ❌ W0 | ⬜ pending |
| 22-02-03 | 02 | 1 | TYPE-03 | feature | `php artisan test --compact --filter=IncidentTypeController` | ❌ W0 | ⬜ pending |
| 22-02-04 | 02 | 1 | TYPE-04 | feature | `php artisan test --compact --filter=IncidentTypeController` | ❌ W0 | ⬜ pending |
| 22-02-05 | 02 | 1 | TYPE-05 | feature | `php artisan test --compact --filter=CloneIncidentType` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/Admin/CategoryControllerTest.php` — stubs for CAT-01, CAT-02, CAT-03
- [ ] `tests/Feature/Admin/IncidentTypeControllerTest.php` — stubs for TYPE-01, TYPE-02, TYPE-03, TYPE-04, TYPE-05

*Existing test infrastructure (Pest, factories, RefreshDatabase) covers framework needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Drag-and-drop reordering | CAT-03 | Browser interaction not testable in Pest | 1. Open /admin/incident-types 2. Drag category to new position 3. Verify order persists after page refresh |
| Icon picker search | CAT-01 | Frontend component interaction | 1. Open create category slide-over 2. Search for "shield" 3. Verify icon grid filters correctly |
| Color picker live preview | CAT-01 | Visual rendering | 1. Open create category slide-over 2. Click color swatch 3. Verify preview updates |
| Toggle active/inactive | TYPE-03 | Frontend switch interaction | 1. Click toggle switch on a type 2. Verify visual state changes and toast appears |

*If none: "All phase behaviors have automated verification."*

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
