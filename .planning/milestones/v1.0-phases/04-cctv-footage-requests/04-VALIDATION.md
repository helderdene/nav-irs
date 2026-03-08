---
phase: 4
slug: cctv-footage-requests
status: draft
nyquist_compliant: true
wave_0_complete: false
created: 2026-03-07
---

# Phase 4 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 with pest-plugin-laravel v4.1 |
| **Config file** | `tests/Pest.php` (Feature tests auto-extend TestCase + RefreshDatabase) |
| **Quick run command** | `php artisan test --compact --filter=CctvRequest` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=CctvRequest`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

All backend tests (RQST-01 through RQST-11) are created in **Plan 01, Task 3**. Frontend validation is covered by **Plan 02, Task 2** (human checkpoint).

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 04-01-01 | 01 | 1 | RQST-01 | structural | `php artisan tinker --execute="..."` | n/a | ⬜ pending |
| 04-01-02 | 01 | 1 | RQST-01..11 | structural | `php artisan route:list --path=cctv-requests && php artisan test --compact --filter=CctvRequest` | n/a | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-01 | feature | `php artisan test --compact --filter=test_operator_can_create` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-02 | feature | `php artisan test --compact --filter=test_other_case_type` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-03 | feature | `php artisan test --compact --filter=test_assign_operator` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-04 | feature | `php artisan test --compact --filter=test_set_result` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-05 | feature | `php artisan test --compact --filter=test_workflow` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-06 | feature | `php artisan test --compact --filter=test_close` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-07 | feature | `php artisan test --compact --filter=test_admin_approve` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-08 | feature | `php artisan test --compact --filter=test_filter` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-09 | feature | `php artisan test --compact --filter=test_sort` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-10 | feature | `php artisan test --compact --filter=test_pagination` | ❌ W0 | ⬜ pending |
| 04-01-03 | 01 | 1 | RQST-11 | feature | `php artisan test --compact --filter=CctvRequestExportTest` | ❌ W0 | ⬜ pending |
| 04-02-01 | 02 | 2 | RQST-01..11 | build | `npm run build` | n/a | ⬜ pending |
| 04-02-02 | 02 | 2 | RQST-01..11 | human-verify | Manual end-to-end verification | n/a | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/CctvRequestTest.php` — stubs for RQST-01 through RQST-10 (created in Plan 01 Task 3)
- [ ] `tests/Feature/CctvRequestExportTest.php` — stubs for RQST-11 (created in Plan 01 Task 3)
- [ ] `composer require maatwebsite/excel:^3.1` — Excel export dependency (installed in Plan 01 Task 1)

*Maatwebsite/Excel is the only new dependency; all other packages are already installed.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| 2-column grid stacks on mobile | RQST-01 | CSS responsive breakpoint | Resize browser to mobile width, verify form fields stack to 1 column |
| StatusBadge color mapping | RQST-05 | Visual verification | Open page, verify each status shows correct badge color |

---

## Validation Sign-Off

- [x] All tasks have `<automated>` verify or Wave 0 dependencies
- [x] Sampling continuity: no 3 consecutive tasks without automated verify
- [x] Wave 0 covers all MISSING references
- [x] No watch-mode flags
- [x] Feedback latency < 15s
- [x] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
