---
phase: 25
slug: dynamic-listing-navigation
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-18
---

# Phase 25 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) + Vitest (if applicable) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Incident` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Incident`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 25-01-01 | 01 | 1 | LIST-01 | feature | `php artisan test --compact --filter=IncidentListing` | ❌ W0 | ⬜ pending |
| 25-01-02 | 01 | 1 | LIST-03 | feature | `php artisan test --compact --filter=IncidentListing` | ❌ W0 | ⬜ pending |
| 25-02-01 | 02 | 1 | LIST-02 | feature | `php artisan test --compact --filter=SidebarNavigation` | ❌ W0 | ⬜ pending |
| 25-02-02 | 02 | 1 | LIST-01 | feature | `php artisan test --compact --filter=IncidentListing` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/DynamicIncident/IncidentListingTest.php` — stubs for LIST-01, LIST-03
- [ ] Existing test infrastructure covers framework setup

*If none: "Existing infrastructure covers all phase requirements."*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Sidebar icon color tinting | LIST-02 | Visual rendering (CSS color) | Verify sidebar category icons show admin-configured Tailwind color tint |
| Mobile card layout | LIST-01 | Responsive layout | Resize browser to 375px, verify card shows doc#, date, first 2 custom fields |
| Mobile filter bottom sheet | LIST-03 | Touch interaction | Tap filter icon on mobile, verify bottom sheet opens with all filter controls |
| View modal ticket section | LIST-01 | Visual layout | Click row for incident with ticket, verify Ticket section shows tracking#, status, department |

*If none: "All phase behaviors have automated verification."*

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
