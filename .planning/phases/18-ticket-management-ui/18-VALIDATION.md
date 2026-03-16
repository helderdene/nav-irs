---
phase: 18
slug: ticket-management-ui
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-16
---

# Phase 18 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4.x (PHP) + Vitest (JS, if needed) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=Ticket` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=Ticket`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 18-01-01 | 01 | 1 | ASGN-02, TKUI-01, TKUI-02 | feature | `php artisan test --compact --filter=TicketController` | ❌ W0 | ⬜ pending |
| 18-01-02 | 01 | 1 | TKUI-03 | feature | `php artisan test --compact --filter=TicketExport` | ❌ W0 | ⬜ pending |
| 18-02-01 | 02 | 1 | ASGN-03, ASGN-04 | feature | `php artisan test --compact --filter=TicketController` | ❌ W0 | ⬜ pending |
| 18-03-01 | 03 | 2 | TKUI-04, ASGN-05 | feature | `php artisan test --compact --filter=Dashboard` | ✅ | ⬜ pending |
| 18-04-01 | 04 | 2 | SC-8 | feature | `php artisan test --compact --filter=TicketController` | ❌ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/Feature/TicketControllerTest.php` — stubs for TKUI-01, TKUI-02, ASGN-02, ASGN-03, ASGN-04, SC-8
- [ ] `tests/Feature/TicketExportTest.php` — stubs for TKUI-03

*Existing test infrastructure (Pest, factories, helpers) covers all framework needs.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Mobile card view renders correctly | TKUI-01 | Visual layout | Open /tickets on 375px viewport, verify card layout |
| Vertical timeline renders chronologically | TKUI-02 | Visual component | Create ticket, transition through states, verify timeline order |
| Dashboard widget placement | TKUI-04 | Visual layout | Open dashboard, verify ticket summary row appears above charts |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
