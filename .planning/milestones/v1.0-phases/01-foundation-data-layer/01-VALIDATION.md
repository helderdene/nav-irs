---
phase: 1
slug: foundation-data-layer
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-07
---

# Phase 1 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 with pestphp/pest-plugin-laravel |
| **Config file** | `phpunit.xml` (uses SQLite in-memory) |
| **Quick run command** | `php artisan test --compact --filter=testName` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=testName`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 1-01-01 | 01 | 1 | FOUN-01 | feature | `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php` | Exists (needs modification) | pending |
| 1-01-02 | 01 | 1 | FOUN-02 | feature | `php artisan test --compact --filter=SessionPersistence` | No -- Wave 0 | pending |
| 1-01-03 | 01 | 1 | FOUN-03 | feature | `php artisan test --compact tests/Feature/Auth/TwoFactorChallengeTest.php` | Exists | pending |
| 1-01-04 | 01 | 1 | FOUN-04 | feature | `php artisan test --compact --filter="rate limited"` | Exists | pending |
| 1-02-01 | 02 | 1 | FOUN-05 | feature | `php artisan test --compact tests/Feature/Auth/RoleAccessTest.php` | No -- Wave 0 | pending |
| 1-02-02 | 02 | 1 | FOUN-06 | feature | `php artisan test --compact tests/Feature/Auth/RoleAssignmentTest.php` | No -- Wave 0 | pending |
| 1-02-03 | 02 | 1 | FOUN-07 | feature | `php artisan test --compact tests/Feature/Auth/RoleMiddlewareTest.php` | No -- Wave 0 | pending |
| 1-03-01 | 03 | 2 | FOUN-08 | feature | `php artisan test --compact tests/Feature/Seeders/BarangaySeederTest.php` | No -- Wave 0 | pending |
| 1-03-02 | 03 | 2 | FOUN-09 | feature | `php artisan test --compact tests/Feature/Seeders/OperatorSeederTest.php` | No -- Wave 0 | pending |
| 1-03-03 | 03 | 2 | FOUN-10 | unit+feature | `php artisan test --compact tests/Unit/DocumentNumberServiceTest.php` | No -- Wave 0 | pending |
| 1-03-04 | 03 | 2 | FOUN-11 | feature | `php artisan test --compact tests/Feature/AuditLogTest.php` | No -- Wave 0 | pending |
| 1-03-05 | 03 | 2 | FOUN-12 | feature | Covered by RefreshDatabase in all tests | Implicit | pending |

*Status: pending / green / red / flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/Auth/AuthenticationTest.php` -- modify existing tests to use username instead of email
- [ ] `tests/Feature/Auth/RoleAccessTest.php` -- covers FOUN-05, FOUN-07
- [ ] `tests/Feature/Auth/RoleAssignmentTest.php` -- covers FOUN-06
- [ ] `tests/Feature/Seeders/BarangaySeederTest.php` -- covers FOUN-08
- [ ] `tests/Feature/Seeders/OperatorSeederTest.php` -- covers FOUN-09
- [ ] `tests/Unit/DocumentNumberServiceTest.php` -- covers FOUN-10 (format, sequence, suffixes)
- [ ] `tests/Feature/AuditLogTest.php` -- covers FOUN-11

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Session persists across browser refresh | FOUN-02 | Browser-level session storage | 1. Log in 2. Refresh browser 3. Verify still authenticated |

*All other phase behaviors have automated verification.*

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
