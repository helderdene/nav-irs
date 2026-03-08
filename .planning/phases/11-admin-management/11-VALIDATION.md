---
phase: 11
slug: admin-management
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 11 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Admin` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Admin`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 11-01-01 | 01 | 1 | ADMN-01 | feature | `php artisan test --compact --filter=UserManagementTest` | ❌ W0 | ⬜ pending |
| 11-01-02 | 01 | 1 | ADMN-02 | feature | `php artisan test --compact --filter=UserManagementTest` | ❌ W0 | ⬜ pending |
| 11-01-03 | 01 | 1 | ADMN-03 | feature | `php artisan test --compact --filter=OperatorManagementTest` | ❌ W0 | ⬜ pending |
| 11-01-04 | 01 | 1 | ADMN-04 | feature | `php artisan test --compact --filter=BarangayManagementTest` | ❌ W0 | ⬜ pending |
| 11-01-05 | 01 | 1 | ADMN-05 | feature | `php artisan test --compact --filter=AuditLogTest` | ❌ W0 | ⬜ pending |
| 11-02-01 | 02 | 1 | ADMN-06 | feature | `php artisan test --compact --filter=OwnershipEnforcementTest` | ❌ W0 | ⬜ pending |
| 11-02-02 | 02 | 1 | ADMN-07 | feature | `php artisan test --compact --filter=RecordDeletionTest` | ❌ W0 | ⬜ pending |
| 11-02-03 | 02 | 1 | ADMN-01 | feature | `php artisan test --compact --filter=DeactivatedUserMiddlewareTest` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/Admin/UserManagementTest.php` — stubs for ADMN-01, ADMN-02
- [ ] `tests/Feature/Admin/OperatorManagementTest.php` — stubs for ADMN-03
- [ ] `tests/Feature/Admin/BarangayManagementTest.php` — stubs for ADMN-04
- [ ] `tests/Feature/Admin/AuditLogTest.php` — stubs for ADMN-05
- [ ] `tests/Feature/OwnershipEnforcementTest.php` — stubs for ADMN-06
- [ ] `tests/Feature/RecordDeletionTest.php` — stubs for ADMN-07
- [ ] `tests/Feature/DeactivatedUserMiddlewareTest.php` — stubs for deactivation blocking

*Existing infrastructure covers test framework — only test file stubs needed.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Confirmation dialog appears before delete | ADMN-07 | Browser UI interaction | Click delete button, verify modal appears with confirmation prompt |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
