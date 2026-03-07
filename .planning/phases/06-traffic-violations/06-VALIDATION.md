---
phase: 6
slug: traffic-violations
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 6 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Violation` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Violation`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 06-01-01 | 01 | 1 | VOVR-01 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-01-02 | 01 | 1 | VOVR-02 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-01-03 | 01 | 1 | VOVR-03 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-01-04 | 01 | 1 | VOVR-04 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-01-05 | 01 | 1 | VOVR-05 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-01-06 | 01 | 1 | VOVR-06 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-01-07 | 01 | 1 | VOVR-07 | feature | `php artisan test --compact --filter=ViolationExportTest` | ❌ W0 | ⬜ pending |
| 06-02-01 | 02 | 1 | VNOV-01 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-02-02 | 02 | 1 | VNOV-02 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-02-03 | 02 | 1 | VNOV-03 | feature | `php artisan test --compact --filter=ViolationTest` | ❌ W0 | ⬜ pending |
| 06-02-04 | 02 | 1 | VNOV-04 | feature | `php artisan test --compact --filter=ViolationExportTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/ViolationTest.php` — stubs for VOVR-01 through VOVR-06, VNOV-01 through VNOV-03
- [ ] `tests/Feature/ViolationExportTest.php` — stubs for VOVR-07, VNOV-04
- [ ] `npx shadcn-vue@latest add tabs` — shadcn Tabs component not yet installed

*Existing infrastructure (Pest, PHPUnit, Spatie MediaLibrary, Maatwebsite/Excel) covers all other needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Photo lightbox display | VOVR-03 | Visual interaction (click-to-zoom) | 1. View a with-OVR violation 2. Click photo thumbnail 3. Verify lightbox opens with full-size image |
| Tab switching resets filters | User constraint | UI interaction state | 1. Set filters on With OVR tab 2. Switch to Without OVR tab 3. Verify filters are reset |
| Edit modal responsive layout | User constraint | Visual layout verification | 1. Open edit modal on desktop 2. Resize to mobile width 3. Verify 2-col -> 1-col layout |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
