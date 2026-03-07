---
phase: 3
slug: shared-components
status: approved
nyquist_compliant: true
wave_0_complete: true
created: 2026-03-07
---

# Phase 3 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Pest 4 (PHP) + Vite build (frontend) |
| **Config file** | `phpunit.xml`, `vite.config.ts` |
| **Quick run command** | `npm run build 2>&1 \| tail -5` |
| **Full suite command** | `php artisan test --compact && npm run build` |
| **Estimated runtime** | ~15 seconds |

---

## Sampling Rate

- **After every task commit:** Run `npm run build` (frontend component compilation)
- **After every plan wave:** Run `php artisan test --compact && npm run build`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 15 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 03-01-T1 | 01 | 1 | COMP-01, COMP-08 | build | `npm run build 2>&1 \| tail -5` | Yes (Vite) | ⬜ pending |
| 03-01-T2 | 01 | 1 | COMP-01, COMP-02, COMP-08 | build+lint | `npm run build 2>&1 \| tail -5 && npm run lint:check 2>&1 \| tail -3` | Yes (Vite) | ⬜ pending |
| 03-02-T1 | 02 | 1 | COMP-05 | build | `npm run build 2>&1 \| tail -5` | Yes (Vite) | ⬜ pending |
| 03-02-T2 | 02 | 1 | COMP-06, COMP-07 | build+lint | `npm run build 2>&1 \| tail -5 && npm run lint:check 2>&1 \| tail -3` | Yes (Vite) | ⬜ pending |
| 03-03-T1 | 03 | 1 | COMP-03, COMP-04 | build | `npm run build 2>&1 \| tail -5` | Yes (Vite) | ⬜ pending |
| 03-03-T2 | 03 | 1 | COMP-03, COMP-04 | feature | `php artisan test --compact --filter=PhotoUpload` | No - created by task | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

**Verification strategy note:** Phase 3 builds frontend Vue components. Plans 01 and 02 create pure Vue components verified via Vite compilation (type checking, import resolution, template compilation). Plan 03 includes a backend test controller with Pest feature tests for photo upload validation. Full end-to-end component testing occurs in module phases (4+) where components are used in real workflows.

---

## Wave 0 Requirements

Existing infrastructure covers frontend component verification:
- Vite build (`npm run build`) validates TypeScript types, Vue SFC compilation, and import resolution
- ESLint (`npm run lint:check`) validates code quality and unused imports
- Pest framework already configured for backend tests

Plan 03 Task 2 creates `tests/Feature/PhotoUploadTest.php` and `TestPhotoUploadController.php` for photo upload server-side validation.

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| DataTable skeleton loading state | COMP-01 | Visual animation timing | Load page, verify skeleton rows appear before data loads |
| Photo drag-and-drop zone | COMP-03 | Browser DnD API visual | Drag image onto upload zone, verify highlight and preview |
| Filter bar immediate response | COMP-02 | Perceived responsiveness | Change dropdown, verify table updates within ~300ms |
| Status badge colors match prototype | COMP-07 | Visual color accuracy | Compare badge colors side-by-side with prototype |
| Modal backdrop and focus trap | COMP-06 | Focus management, visual overlay | Open modal, try tabbing, verify focus stays within |
| Form validation on blur | COMP-05 | Requires user interaction | Tab through form fields, verify error appears on blur for invalid input |

---

## Validation Sign-Off

- [x] All tasks have `<automated>` verify or Wave 0 dependencies
- [x] Sampling continuity: no 3 consecutive tasks without automated verify
- [x] Wave 0 covers all MISSING references
- [x] No watch-mode flags
- [x] Feedback latency < 15s
- [x] `nyquist_compliant: true` set in frontmatter

**Approval:** approved 2026-03-07
