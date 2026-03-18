---
phase: 24
slug: dynamic-incident-form
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-18
---

# Phase 24 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4.x (PHP) |
| **Config file** | phpunit.xml |
| **Quick run command** | `php artisan test --compact --filter=DynamicIncident` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=DynamicIncident`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 24-01-01 | 01 | 1 | FORM-02 | feature | `php artisan test --compact --filter=StoreDynamicIncident` | ❌ W0 | ⬜ pending |
| 24-01-02 | 01 | 1 | FORM-02 | feature | `php artisan test --compact --filter=DynamicValidation` | ❌ W0 | ⬜ pending |
| 24-02-01 | 02 | 2 | FORM-01 | manual | Browser: dynamic fields render per schema | N/A | ⬜ pending |
| 24-02-02 | 02 | 2 | FORM-03 | manual | Browser: type selector shows categories from DB | N/A | ⬜ pending |
| 24-02-03 | 02 | 2 | FORM-04 | manual | Browser: photo slots match field_schema | N/A | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/DynamicIncident/StoreDynamicIncidentTest.php` — stubs for FORM-02 (dynamic validation)
- [ ] Test factories for IncidentCategory, IncidentType, Incident already exist from Phase 21

*Existing test infrastructure covers framework setup. Only new test files needed.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Dynamic field rendering | FORM-01 | Vue component rendering requires browser | Select type, verify fields match field_schema |
| Type selector with categories | FORM-03 | Visual layout with icons/colors | Open form, verify categories grouped with correct icons |
| Photo upload slots | FORM-04 | File upload UX requires browser | Select type with photo fields, verify slots appear |
| Step skip logic | CONTEXT | Conditional stepper steps | Select type with no custom fields, verify step 3 skips |
| Mobile accordion | CONTEXT | Responsive behavior | Open form on mobile viewport, verify collapsible categories |

*Frontend behaviors require manual browser verification. Backend validation has automated tests.*

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
