# Phase 5: Unified Incident Entry Form - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Single 5-step form for creating all 7 incident types (CCTV Request, Violation w/OVR, Violation w/o OVR, Accident, Apprehension, Waste Disposal, Electrical) with role-based type filtering and automatic routing to the correct module table. Covers UNIF-01 through UNIF-13. Module index pages (Phases 6-8) are not delivered — only the creation path. Detailed spec at `docs/unified_entry_form_spec.md`.

</domain>

<decisions>
## Implementation Decisions

### Form presentation
- Full dedicated page at `/incidents/create` inside AppLayout (not a modal or slide-over)
- FAB button is pill-shaped with + icon and "Log Incident" text label, fixed bottom-right on all authenticated pages
- FAB navigates to the form page via Inertia visit
- Ctrl/Cmd+N keyboard shortcut also navigates to `/incidents/create`
- "Log Incident" also appears as a top-level sidebar navigation item (above module links)
- Three entry points total: FAB button, sidebar nav item, keyboard shortcut
- Pressing Escape on the form page shows "Discard changes?" confirmation dialog if any fields are dirty; silent navigation back if form is untouched

### Type selector cards
- Cards show: lucide icon, type name, 1-line description
- Selected card gets blue border highlight
- "Select Incident Type" heading with subtitle "Choose the type of incident to log." above the card grid
- Desktop: 3-column responsive grid
- Mobile: full-width stacked list items (icon left, title + description right) — optimized for enforcers seeing only 3 types
- Clicking a card auto-advances to Step 2 immediately (no separate Next button on Step 1)

### Step navigation UX
- Stepper: horizontal numbered circles (1-5) connected by lines with labels below (Type, Info, Details, Photos, Review)
- Current step: filled blue circle with number; completed steps: checkmark icon; upcoming: grey outline
- Completed steps are clickable to jump back directly (e.g., from Step 4, click Step 2)
- Forward-only via Next button (can't click ahead to uncompleted steps)
- Validation triggers on Next click: inline errors below fields + summary banner at top if errors exist; blocks advancement until fixed
- Subtle slide-fade transition (200ms) between steps — content slides left on advance, right on back

### Draft save behavior
- Deferred — not included in Phase 5
- Confirm-on-escape dialog provides sufficient data loss protection for v1
- Can be added as a quick enhancement in a later phase

### Claude's Discretion
- Lucide icon choices for each of the 7 incident type cards
- Card description text for each type
- Stepper component styling details (circle sizes, connector line style)
- Back/Next button placement and styling
- Step 5 review card layout and section grouping
- Photo upload step layout (reuses existing PhotoUpload component)
- Redirect highlight-pulse animation timing and style
- Form field layout within each step (2-column grid on desktop, 1-column mobile as per Phase 4 pattern)
- Error summary banner design

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **FormField, FormSelect, FormDateInput, FormTimeInput, FormTextarea** (`resources/js/components/`): Form wrappers with validation feedback — use for all shared and type-specific fields
- **PhotoUpload** (`resources/js/components/PhotoUpload.vue`): Drag-drop with thumbnail preview, 10MB max, JPG/PNG/WEBP — reuse for Step 4 with dynamic photo slots per type
- **ConfirmDialog** (`resources/js/components/ConfirmDialog.vue`): Dialog with confirm/cancel — use for Escape discard confirmation
- **Card** (`resources/js/components/ui/card/`): shadcn-vue Card component — use for type selector cards
- **DocumentNumberService** (`app/Services/DocumentNumberService.php`): Generates MMDDYY-####[-suffix] with DB locking — extend to support all 7 type suffixes
- **All 7 Eloquent models** (`app/Models/`): CctvRequest, Violation, Accident, Apprehension, WasteDisposal, ElectricalIncident — all exist with fillable, casts, relationships
- **StatusBadge** (`resources/js/components/StatusBadge.vue`): CVA variants — may use in review step
- **Barangay, Operator models** (`app/Models/`): Reference data for dropdown population

### Established Patterns
- **Inertia useForm**: For form submission with server-side validation (used in Phase 4 CCTV Request create/edit)
- **FormRequest classes**: Server-side validation via dedicated request classes
- **Gate::authorize()**: Used instead of `$this->authorize()` (Laravel 12 base Controller lacks AuthorizesRequests)
- **Wayfinder route functions**: TypeScript route generation for type-safe frontend-backend bindings
- **2-column form grid**: Desktop 2-column, mobile 1-column (established in Phase 4)

### Integration Points
- **`routes/web.php`**: Add `GET /incidents/create` and `POST /incidents` routes
- **`AppSidebarLayout.vue`** or sidebar nav config: Add "Log Incident" top-level nav item
- **`AppLayout.vue`**: Add FAB button component and Ctrl+N keyboard listener
- **`HandleInertiaRequests.php`**: May need to share `allowedTypes` globally for FAB visibility
- **Module index pages** (`resources/js/pages/modules/`): Add highlight-pulse CSS + flash highlight detection (cctv-requests/Index.vue exists; other modules are Phases 6-8)

</code_context>

<specifics>
## Specific Ideas

- Spec reference: `docs/unified_entry_form_spec.md` contains full field matrix, validation rules, component architecture, backend service design, photo slot mapping, and database mapping
- Doc number pre-generated server-side per type, displayed read-only; regenerated when type changes
- Changing type preserves shared fields, clears type-specific fields
- Step 3 label dynamically changes per type (e.g., "Case Details", "Violation Details", "Accident Details")
- Submit button label changes per type: "Save Request", "Log Violation", "Log Apprehension", etc.
- After save, redirect to module index page with new record highlighted via pulse animation
- Enforcer role sees only: Violation w/OVR, Violation w/o OVR, Apprehension (3 of 7 types)

</specifics>

<deferred>
## Deferred Ideas

- Draft save/restore via localStorage — deferred from Phase 5; add as enhancement later
- Enter key to advance steps — nice-to-have, defer unless trivial

</deferred>

---

*Phase: 05-unified-incident-entry-form*
*Context gathered: 2026-03-08*
