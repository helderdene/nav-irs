---
phase: 26
slug: service-layer-adaptation
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-18
---

# Phase 26 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4.x (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter={TestName}` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter={TestName}`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 26-01-01 | 01 | 1 | SVC-01 | feature | `php artisan test --compact --filter=DynamicDashboardTest` | create | pending |
| 26-01-02 | 01 | 1 | SVC-01 | build | `npm run build` | n/a | pending |
| 26-02-01 | 02 | 1 | SVC-02 | feature | `php artisan test --compact --filter=DynamicReportExportTest` | create | pending |
| 26-02-02 | 02 | 1 | SVC-02 | build | `npm run build` | n/a | pending |
| 26-03-01 | 03 | 2 | SVC-03 | feature | `php artisan test --compact --filter=DynamicTicketTest && php artisan test --compact --filter=TicketControllerTest && php artisan test --compact --filter=TicketServiceTest` | create + update | pending |
| 26-03-02 | 03 | 2 | SVC-03 | build | `npm run build` | n/a | pending |

*Status: pending / green / red / flaky*

---

## Wave 0 Requirements

- [ ] Update existing `tests/Feature/DashboardTest.php` — rewrite to test unified Incident queries (Plan 26-01 Task 1 step 5)
- [ ] Update existing `tests/Feature/DashboardTicketTest.php` — update for dynamic type labels (Plan 26-01 Task 1 step 5)
- [ ] Update existing `tests/Feature/ReportExportTest.php` — rewrite to test dynamic exports (Plan 26-02 Task 1 step 11)
- [ ] Update existing `tests/Feature/ReportPageTest.php` — update for dynamic report page (Plan 26-02 Task 1 step 11)
- [ ] Update existing `tests/Feature/TicketControllerTest.php` — update for dynamic type filtering (Plan 26-03 Task 1 step 5)
- [ ] Update existing `tests/Feature/TicketServiceTest.php` — update for simplified syncIncidentStatus (Plan 26-03 Task 1 step 5)

*Existing test infrastructure (Pest 4, PHPUnit 12) covers all framework needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Dashboard charts render correctly with Chart.js | SVC-01 | Visual rendering | Open dashboard, verify summary cards show per-type counts, charts display data |
| Report card grid shows dynamic types | SVC-02 | Visual layout | Open Reports page, verify one card per active type with icon and color |
| Ticket status badge on listing | SVC-03 | Visual indicator | Create incident with ticket, verify badge visible on listing row |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
