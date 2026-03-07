---
phase: 3
slug: shared-components
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-07
---

# Phase 3 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=SharedComponent` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=SharedComponent`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 03-01-01 | 01 | 1 | COMP-01 | feature | `php artisan test --compact --filter=DataTableTest` | No - Wave 0 | ⬜ pending |
| 03-01-02 | 01 | 1 | COMP-02 | feature | `php artisan test --compact --filter=FilterBarTest` | No - Wave 0 | ⬜ pending |
| 03-01-03 | 01 | 1 | COMP-08 | feature | `php artisan test --compact --filter=PaginationTest` | No - Wave 0 | ⬜ pending |
| 03-02-01 | 02 | 1 | COMP-03 | feature | `php artisan test --compact --filter=PhotoUploadTest` | No - Wave 0 | ⬜ pending |
| 03-02-02 | 02 | 1 | COMP-04 | feature | `php artisan test --compact --filter=PhotoUploadTest` | No - Wave 0 | ⬜ pending |
| 03-02-03 | 02 | 1 | COMP-05 | feature | `php artisan test --compact --filter=FormInputTest` | No - Wave 0 | ⬜ pending |
| 03-03-01 | 03 | 1 | COMP-06 | feature | `php artisan test --compact --filter=ModalTest` | No - Wave 0 | ⬜ pending |
| 03-03-02 | 03 | 1 | COMP-07 | feature | `php artisan test --compact --filter=StatusBadgeTest` | No - Wave 0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/SharedComponentTest.php` — test endpoint for rendering shared components with test data
- [ ] Demo controller and route for component showcase (backend test target)
- [ ] Photo upload test: file validation, medialibrary association

*Note: Wave 0 test stubs should be created in the first plan that touches each component.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| DataTable skeleton loading state | COMP-01 | Visual animation timing | Load page, verify skeleton rows appear before data loads |
| Photo drag-and-drop zone | COMP-03 | Browser DnD API visual | Drag image onto upload zone, verify highlight and preview |
| Filter bar immediate response | COMP-02 | Perceived responsiveness | Change dropdown, verify table updates within ~300ms |
| Status badge colors match prototype | COMP-07 | Visual color accuracy | Compare badge colors side-by-side with prototype |
| Modal backdrop and focus trap | COMP-06 | Focus management, visual overlay | Open modal, try tabbing, verify focus stays within |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
