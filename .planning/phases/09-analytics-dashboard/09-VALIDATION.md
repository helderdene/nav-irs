---
phase: 9
slug: analytics-dashboard
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 9 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | phpunit.xml |
| **Quick run command** | `php artisan test --compact --filter=Dashboard` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Dashboard`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 09-01-01 | 01 | 1 | DASH-01 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-01-02 | 01 | 1 | DASH-02 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-01-03 | 01 | 1 | DASH-03 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-01-04 | 01 | 1 | DASH-04 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-01-05 | 01 | 1 | DASH-05 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-02-01 | 02 | 1 | DASH-06 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-02-02 | 02 | 1 | DASH-07 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-02-03 | 02 | 1 | DASH-08 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |
| 09-03-01 | 03 | 1 | DASH-09 | feature | `php artisan test --compact --filter=DashboardTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] Expand `tests/Feature/DashboardTest.php` — currently has basic auth tests only, needs comprehensive dashboard data verification tests
- [ ] Create test factory states for all 6 modules with known counts for deterministic assertions
- [ ] No unit test for DashboardService — create as part of DashboardTest or separate file

*Existing test infrastructure (Pest v4, phpunit.xml) covers framework needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Chart.js renders correctly | DASH-02, DASH-03, DASH-04, DASH-05 | Visual rendering requires browser | Load dashboard, verify 4 charts render with correct data |
| Summary card trend indicators | DASH-01 | Visual arrow/color requires browser | Check trend arrows show correct direction |
| Activity feed click navigation | DASH-08 | Browser navigation behavior | Click feed items, verify navigation to correct module index |
| Filter dropdown instant reload | DASH-09 | UX interaction pattern | Change each filter, verify all widgets update without page refresh |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
