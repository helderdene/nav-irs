---
phase: 7
slug: apprehensions-accidents
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 7 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact tests/Feature/ApprehensionTest.php tests/Feature/AccidentTest.php` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact tests/Feature/ApprehensionTest.php tests/Feature/AccidentTest.php`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 07-01-01 | 01 | 1 | APPR-01 | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php` | Wave 0 | pending |
| 07-01-02 | 01 | 1 | APPR-02 | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php` | Wave 0 | pending |
| 07-01-03 | 01 | 1 | APPR-03 | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php` | Wave 0 | pending |
| 07-01-04 | 01 | 1 | APPR-04 | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php` | Wave 0 | pending |
| 07-01-05 | 01 | 1 | APPR-05 | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php` | Wave 0 | pending |
| 07-01-06 | 01 | 1 | APPR-06 | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php` | Wave 0 | pending |
| 07-01-07 | 01 | 1 | APPR-07 | feature | `php artisan test --compact tests/Feature/ApprehensionTest.php` | Wave 0 | pending |
| 07-01-08 | 01 | 1 | APPR-08 | feature | `php artisan test --compact tests/Feature/ApprehensionExportTest.php` | Wave 0 | pending |
| 07-02-01 | 02 | 1 | ACCD-01 | feature | `php artisan test --compact tests/Feature/AccidentTest.php` | Wave 0 | pending |
| 07-02-02 | 02 | 1 | ACCD-02 | feature | `php artisan test --compact tests/Feature/AccidentTest.php` | Wave 0 | pending |
| 07-02-03 | 02 | 1 | ACCD-03 | feature | `php artisan test --compact tests/Feature/AccidentTest.php` | Wave 0 | pending |
| 07-02-04 | 02 | 1 | ACCD-04 | feature | `php artisan test --compact tests/Feature/AccidentTest.php` | Wave 0 | pending |
| 07-02-05 | 02 | 1 | ACCD-05 | feature | `php artisan test --compact tests/Feature/AccidentTest.php` | Wave 0 | pending |
| 07-02-06 | 02 | 1 | ACCD-06 | feature | `php artisan test --compact tests/Feature/AccidentExportTest.php` | Wave 0 | pending |

*Status: pending · green · red · flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/ApprehensionTest.php` — stubs for APPR-01 through APPR-07
- [ ] `tests/Feature/ApprehensionExportTest.php` — stubs for APPR-08
- [ ] `tests/Feature/AccidentTest.php` — stubs for ACCD-01 through ACCD-05
- [ ] `tests/Feature/AccidentExportTest.php` — stubs for ACCD-06

*Framework install: Not needed — Pest 4 already configured. Factories already exist.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Photo lightbox opens on thumbnail click | APPR-06, ACCD-04 | Browser visual interaction | Click photo thumbnail in view modal, verify full-size image displays in lightbox overlay |
| StatusBadge party type colors render correctly | ACCD-02 | Visual CSS verification | View accidents index, verify Individual=blue, Pedestrian=orange, Passenger=purple badges |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
