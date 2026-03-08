---
phase: 12
slug: login-page-the-same-with-the-prototype-and-welcome-page-redirects-directly-to-login-page
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 12 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 12-01-01 | 01 | 1 | P12-01 | feature | `php artisan test --compact --filter="login screen can be rendered"` | ✅ | ⬜ pending |
| 12-01-02 | 01 | 1 | P12-02 | feature | `php artisan test --compact tests/Feature/Auth/WelcomeRedirectTest.php` | ❌ W0 | ⬜ pending |
| 12-01-03 | 01 | 1 | P12-03 | feature | `php artisan test --compact tests/Feature/Auth/WelcomeRedirectTest.php` | ❌ W0 | ⬜ pending |
| 12-01-04 | 01 | 1 | P12-04 | feature | `php artisan test --compact --filter="users can authenticate"` | ✅ | ⬜ pending |
| 12-01-05 | 01 | 1 | P12-05 | feature | `php artisan test --compact --filter="users can logout"` | ✅ | ⬜ pending |
| 12-01-06 | 01 | 1 | P12-06 | manual | Manual verification (session persistence) | N/A | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/Auth/WelcomeRedirectTest.php` — stubs for P12-02, P12-03 (guest and auth redirect)

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Remember me checkbox functions | P12-06 | Session persistence requires browser-level verification | 1. Login with "Remember me" checked 2. Close browser 3. Reopen and verify session persists |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
