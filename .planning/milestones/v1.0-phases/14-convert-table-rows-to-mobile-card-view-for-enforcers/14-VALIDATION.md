---
phase: 14
slug: convert-table-rows-to-mobile-card-view-for-enforcers
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 14 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest v4 |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 14-01-01 | 01 | 1 | DataTable card slot | integration | `php artisan test --compact` | ✅ | ⬜ pending |
| 14-01-02 | 01 | 1 | CardActionMenu component | manual-only | N/A | N/A | ⬜ pending |
| 14-02-01 | 02 | 2 | CCTV card template | integration | `php artisan test --compact --filter=CctvRequest` | ✅ | ⬜ pending |
| 14-02-02 | 02 | 2 | Violations card template | integration | `php artisan test --compact --filter=Violation` | ✅ | ⬜ pending |
| 14-02-03 | 02 | 2 | Accidents card template | integration | `php artisan test --compact --filter=Accident` | ✅ | ⬜ pending |
| 14-02-04 | 02 | 2 | Apprehensions card template | integration | `php artisan test --compact --filter=Apprehension` | ✅ | ⬜ pending |
| 14-02-05 | 02 | 2 | Waste Disposal card template | integration | `php artisan test --compact --filter=WasteDisposal` | ✅ | ⬜ pending |
| 14-02-06 | 02 | 2 | Electrical card template | integration | `php artisan test --compact --filter=Electrical` | ✅ | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

Existing infrastructure covers all phase requirements. This phase is purely frontend — Vue component changes verified by:
1. Existing Pest integration tests (Inertia page rendering)
2. Manual mobile browser verification

*No new test files or framework installs needed.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Card view renders on mobile viewport | Responsive toggle | CSS breakpoint behavior, not testable in Pest | Open each module in Chrome DevTools at 375px width, verify cards visible and table hidden |
| Table view renders on desktop viewport | Responsive toggle | CSS breakpoint behavior | Resize to 1024px+, verify table visible and cards hidden |
| Card tap opens view modal | Card interaction | Vue event handling, not testable in Pest | Tap a card on mobile, verify view modal opens with correct data |
| Three-dot menu shows correct actions per role | Role permissions | Frontend UI behavior | Log in as enforcer/admin/viewer, verify menu items match permissions |
| Sort dropdown triggers server-side sort | Sort integration | Frontend-to-backend flow | Select a sort option on mobile, verify card order changes |
| Highlight pulse works on cards | Highlight after create | CSS animation + DOM ID matching | Create a new record, verify redirect highlights the new card on mobile |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
