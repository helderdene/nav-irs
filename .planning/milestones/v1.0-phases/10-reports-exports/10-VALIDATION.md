---
phase: 10
slug: reports-exports
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 10 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | phpunit.xml |
| **Quick run command** | `php artisan test --compact --filter=Report` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Report`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 10-01-01 | 01 | 1 | REPT-08 | feature | `php artisan test --compact --filter=ReportPageTest` | ❌ W0 | ⬜ pending |
| 10-01-02 | 01 | 1 | REPT-01 | feature | `php artisan test --compact --filter=ReportCctvRequestTest` | ❌ W0 | ⬜ pending |
| 10-01-03 | 01 | 1 | REPT-03 | feature | `php artisan test --compact --filter=ReportViolationsTest` | ❌ W0 | ⬜ pending |
| 10-01-04 | 01 | 1 | REPT-04 | feature | `php artisan test --compact --filter=ReportApprehensionsTest` | ❌ W0 | ⬜ pending |
| 10-01-05 | 01 | 1 | REPT-05 | feature | `php artisan test --compact --filter=ReportWasteDisposalTest` | ❌ W0 | ⬜ pending |
| 10-01-06 | 01 | 1 | REPT-07 | feature | `php artisan test --compact --filter=ReportFilterTest` | ❌ W0 | ⬜ pending |
| 10-02-01 | 02 | 2 | REPT-02 | feature | `php artisan test --compact --filter=ReportMonthlyAccommodationTest` | ❌ W0 | ⬜ pending |
| 10-02-02 | 02 | 2 | REPT-06 | feature | `php artisan test --compact --filter=ReportAnnualSummaryTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `composer require barryvdh/laravel-dompdf` — install PDF generation library
- [ ] `tests/Feature/ReportPageTest.php` — stubs for REPT-08 (page renders, authorization)
- [ ] `tests/Feature/ReportExportTest.php` — stubs for REPT-01 through REPT-07 (all 7 reports generate, filters respected, audit logged)
- [ ] Update `tests/Feature/PlaceholderPageTest.php` — remove /reports from placeholder test

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Excel logo renders in header | REPT-01 | Image rendering visual check | Download Excel, verify city logo appears in header row |
| PDF layout matches government style | REPT-02 | Visual layout quality | Generate PDF, verify logo, tables, footer render correctly |
| Alternating row colors in Excel | REPT-01 | Visual styling check | Download Excel, verify alternating row shading |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
