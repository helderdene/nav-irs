---
phase: 15
slug: department-admin-crud
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-16
---

# Phase 15 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP feature tests) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Department` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~5 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Department`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 5 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 15-01-01 | 01 | 1 | ASGN-01 | feature | `php artisan test --compact --filter=DepartmentControllerTest` | ❌ W0 | ⬜ pending |
| 15-02-01 | 02 | 1 | ASGN-01 | feature | `php artisan test --compact --filter=DepartmentPageTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/Admin/DepartmentControllerTest.php` — stubs for ASGN-01 (CRUD endpoints)
- [ ] `tests/Feature/Admin/DepartmentPageTest.php` — stubs for ASGN-01 (Inertia page rendering)

*Existing infrastructure covers test framework and fixtures.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Department appears in sidebar under Admin | ASGN-01 | Navigation rendering is visual | Login as admin, verify "Departments" appears in Admin section |
| Dialog modal opens for create/edit | ASGN-01 | Modal interaction requires browser | Click "Add Department" button, verify dialog opens |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 5s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
