---
phase: 13
slug: add-viewer-role-for-lgu-administrative-users
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 13 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=ViewerRole` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=ViewerAccessTest`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 13-01-01 | 01 | 1 | VIEW-01 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-02 | 01 | 1 | VIEW-02 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-03 | 01 | 1 | VIEW-03 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-04 | 01 | 1 | VIEW-04 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-05 | 01 | 1 | VIEW-05 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-06 | 01 | 1 | VIEW-06 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-07 | 01 | 1 | VIEW-07 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-08 | 01 | 1 | VIEW-08 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-09 | 01 | 1 | VIEW-09 | feature | `php artisan test --compact --filter=ViewerAccessTest` | ❌ W0 | ⬜ pending |
| 13-01-10 | 01 | 1 | VIEW-10 | feature | `php artisan test --compact --filter=UserManagementTest` | ❌ W0 | ⬜ pending |
| 13-01-11 | 01 | 1 | VIEW-11 | feature | `php artisan test --compact --filter=NavigationTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/ViewerAccessTest.php` — covers VIEW-01 through VIEW-09
- [ ] Update `tests/Feature/Admin/UserManagementTest.php` — covers VIEW-10
- [ ] Update `tests/Feature/NavigationTest.php` — covers VIEW-11 regression

*Existing test infrastructure (Pest v4, phpunit.xml) covers framework needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| FAB hidden for viewer | VIEW-05 | Vue component visibility (JS render) | Login as viewer, verify no FAB visible on any page |
| Ctrl+N shortcut disabled | VIEW-05 | Keyboard shortcut JS behavior | Login as viewer, press Ctrl+N, verify no create page |
| NavUser shows "LGU Viewer" | VIEW-DISPLAY | Display label mapping | Login as viewer, check NavUser dropdown shows "LGU Viewer" |
| Sidebar matches operator view | VIEW-NAV | Visual parity check | Compare viewer sidebar with operator sidebar |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
