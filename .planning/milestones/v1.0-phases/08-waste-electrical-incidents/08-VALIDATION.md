---
phase: 08
slug: waste-electrical-incidents
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-08
---

# Phase 08 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) |
| **Config file** | `phpunit.xml` |
| **Quick run command** | `php artisan test --compact --filter=WasteDisposal` |
| **Full suite command** | `php artisan test --compact` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `php artisan test --compact --filter=WasteDisposal` or `--filter=ElectricalIncident`
- **After every plan wave:** Run `php artisan test --compact`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 08-01-01 | 01 | 1 | WAST-01..07 | feature | `php artisan test --compact --filter=WasteDisposalTest` | ❌ W0 | ⬜ pending |
| 08-01-02 | 01 | 1 | WAST-07 | feature | `php artisan test --compact --filter=WasteDisposalExportTest` | ❌ W0 | ⬜ pending |
| 08-01-03 | 01 | 1 | ELEC-01..06 | feature | `php artisan test --compact --filter=ElectricalIncidentTest` | ❌ W0 | ⬜ pending |
| 08-01-04 | 01 | 1 | ELEC-06 | feature | `php artisan test --compact --filter=ElectricalIncidentExportTest` | ❌ W0 | ⬜ pending |
| 08-02-01 | 02 | 2 | WAST-03,06 | manual | Visual verification | N/A | ⬜ pending |
| 08-02-02 | 02 | 2 | ELEC-04,05 | manual | Visual verification | N/A | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

*Existing infrastructure covers all phase requirements. Pest 4 and Maatwebsite/Excel already installed. Test files will be created as part of Plan 08-01 tasks.*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Before/after photo side-by-side layout | WAST-03 | Visual layout verification | View waste disposal with both photos, verify side-by-side on desktop and stacked on mobile |
| Cleanup StatusBadge rendering | WAST-05 | Visual color/state check | Verify green "Cleaned" badge when cleanup_at set, orange "Pending" when null |
| Electrical photo in view modal | ELEC-04 | Visual rendering | Click eye icon on electrical incident with photo, verify thumbnail + lightbox |
| Filter by cleanup status | WAST-06 | Interactive behavior | Select "Cleaned" filter, verify only cleaned records show; select "Pending", verify only pending |

*If none: "All phase behaviors have automated verification."*

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 15s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
