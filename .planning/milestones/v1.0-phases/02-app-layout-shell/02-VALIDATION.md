---
phase: 2
slug: app-layout-shell
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-07
---

# Phase 2 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Layout` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~5 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Layout` or `--filter=Navigation`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 5 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 02-01-01 | 01 | 1 | LAYO-01 | feature | `php artisan test --compact tests/Feature/LayoutTest.php` | ❌ W0 | ⬜ pending |
| 02-01-02 | 01 | 1 | LAYO-02 | feature | `php artisan test --compact tests/Feature/NavigationTest.php` | ❌ W0 | ⬜ pending |
| 02-01-03 | 01 | 1 | LAYO-03 | feature | `php artisan test --compact tests/Feature/LayoutTest.php` | ❌ W0 | ⬜ pending |
| 02-01-04 | 01 | 1 | LAYO-04 | manual-only | N/A — requires browser viewport testing | N/A | ⬜ pending |
| 02-01-05 | 01 | 1 | LAYO-05 | feature | `php artisan test --compact tests/Feature/FlashMessageTest.php` | ❌ W0 | ⬜ pending |
| 02-01-06 | 01 | 1 | LAYO-06 | manual-only | N/A — visual verification | N/A | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/LayoutTest.php` — stubs for LAYO-01, LAYO-03 (sidebar structure, breadcrumb, user info, logout)
- [ ] `tests/Feature/NavigationTest.php` — stubs for LAYO-02 (role-based nav visibility, active state, badge counts in shared data)
- [ ] `tests/Feature/FlashMessageTest.php` — stubs for LAYO-05 (flash data in Inertia shared props)
- [ ] `tests/Feature/PlaceholderPageTest.php` — placeholder routes return 200 for authorized users

*Existing infrastructure covers framework install.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Sidebar collapses to hamburger on mobile | LAYO-04 | Requires browser viewport resize | 1. Open app in browser 2. Resize to <768px 3. Verify sidebar hidden 4. Verify hamburger menu appears 5. Click hamburger, verify nav items show |
| Color palette matches prototype | LAYO-06 | Visual comparison | 1. Open app alongside `docs/cctv_prototype_4.html` 2. Compare sidebar background color (navy #0f1f3d) 3. Compare active nav item (blue #2563eb) 4. Compare fonts (Outfit body, IBM Plex Mono labels) |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 5s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
