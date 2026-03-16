---
phase: 17-incident-form-extension
plan: 02
subsystem: frontend
tags: [vue, inertia, form, incident, reporter, ticket]

# Dependency graph
requires:
  - phase: 17-incident-form-extension
    plan: 01
    provides: sourceTypeOptions Inertia prop, IncidentService ticket integration, reporter validation rules
provides:
  - Reporter fields (source_type, reporter_name, reporter_phone) in incident form Step 2
  - Reporter & Ticket review card in Step 5 FormReview
  - Role-gated reporter section (hidden from enforcers)
affects: [18-ticket-management]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - "Role-gated form section via v-if with isEnforcer prop"
    - "Null-coalescing for FormSelect (??undefined) vs FormField (??'') model-value binding"
    - "Computed label lookup for enum-backed dropdown display in review"

key-files:
  created: []
  modified:
    - resources/js/components/IncidentForm/types.ts
    - resources/js/components/IncidentForm/IncidentForm.vue
    - resources/js/components/IncidentForm/SharedFields.vue
    - resources/js/components/IncidentForm/FormReview.vue
    - resources/js/pages/incidents/Create.vue

key-decisions:
  - "Reporter fields placed after Notes in SharedFields with border-t divider, not in a separate step"
  - "sourceTypeLabel computed resolves enum value to human-readable label for review display"

patterns-established:
  - "Role-gated optional form sections with v-if=!isEnforcer"
  - "Reporter field clearing on incident type switch via clearTypeFields()"

requirements-completed: [TKTC-01]

# Metrics
duration: 3min
completed: 2026-03-16
---

# Phase 17 Plan 02: Frontend Reporter Fields & Review Card Summary

**Role-gated reporter section (Source Type, Reporter Name, Reporter Phone) in Step 2 with Reporter & Ticket review card in Step 5, hidden from enforcers**

## Performance

- **Duration:** 3 min
- **Started:** 2026-03-16T09:51:01Z
- **Completed:** 2026-03-16T09:54:20Z
- **Tasks:** 2
- **Files modified:** 5

## Accomplishments
- Extended IncidentFormData type with source_type, reporter_name, reporter_phone (all string | null)
- Create.vue accepts and passes sourceTypeOptions prop via v-bind pass-through
- IncidentForm.vue initializes 3 reporter fields as null, clears them on type switch, passes isEnforcer and sourceTypeOptions to SharedFields and FormReview
- SharedFields.vue renders 3-field reporter section below Notes with "Reporter Information (Optional)" heading, hidden from enforcers via v-if
- FormReview.vue shows "Reporter & Ticket" card with source type label and optional name/phone when filled, or "No reporter -- no ticket will be created" when empty
- TypeScript compilation succeeds (no errors in changed files)
- Production build succeeds
- All 32 incident backend tests pass (regression check)

## Task Commits

Each task was committed atomically:

1. **Task 1: Extend IncidentFormData type and wire reporter fields through IncidentForm, SharedFields, and Create page**
   - `7767cc6` (feat) - Extend incident form with reporter fields and prop wiring

2. **Task 2: Add Reporter & Ticket review card to FormReview**
   - `2655272` (feat) - Add Reporter & Ticket review card to FormReview

## Files Created/Modified
- `resources/js/components/IncidentForm/types.ts` - Added source_type, reporter_name, reporter_phone to IncidentFormData
- `resources/js/components/IncidentForm/IncidentForm.vue` - Added sourceTypeOptions prop, reporter fields to useForm/clearTypeFields, passed isEnforcer and sourceTypeOptions to SharedFields and FormReview
- `resources/js/components/IncidentForm/SharedFields.vue` - Added isEnforcer and sourceTypeOptions props, rendered reporter section with 3 fields in grid below Notes
- `resources/js/components/IncidentForm/FormReview.vue` - Added isEnforcer, sourceTypeOptions props, sourceTypeLabel computed, Reporter & Ticket card
- `resources/js/pages/incidents/Create.vue` - Added sourceTypeOptions to defineProps type

## Decisions Made
- Reporter fields placed after Notes in SharedFields with a border-t divider heading, consistent with the form's visual hierarchy
- sourceTypeLabel computed resolves the raw enum value (e.g., "cctv") to a human-readable label (e.g., "CCTV Monitoring") using the sourceTypeOptions prop

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

Pre-existing TypeScript errors in FormSelect.vue (AcceptableValue type) and module Index pages (User type overlap) are unrelated to this plan's changes. No new issues introduced.

## User Setup Required

None - frontend-only changes. Run `npm run dev` or `npm run build` to see changes.

## Next Phase Readiness
- Phase 17 (Incident Form Extension) is now complete -- both plans executed
- Full incident form flow: type selection -> shared fields with optional reporter section -> type-specific fields -> photos -> review with Reporter & Ticket card -> submit
- Backend creates ticket when source_type is provided, frontend displays reporter data in review
- Ready for Phase 18 (Ticket Management UI)

## Self-Check: PASSED

All 5 modified files exist. Both commit hashes (7767cc6, 2655272) verified in git log.

---
*Phase: 17-incident-form-extension*
*Completed: 2026-03-16*
