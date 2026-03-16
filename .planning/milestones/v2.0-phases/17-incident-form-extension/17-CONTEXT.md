# Phase 17: Incident Form Extension - Context

**Gathered:** 2026-03-16
**Status:** Ready for planning

<domain>
## Phase Boundary

Extend the unified 5-step incident form to optionally capture reporter information (name, phone, source type) and create a ticket linked to the incident on submission. The form step count stays at 5. Ticket management UI, assignment, and SMS are separate phases.

</domain>

<decisions>
## Implementation Decisions

### Reporter Fields Placement
- Add reporter fields inside Step 2 (Shared Fields), below existing fields (after Notes)
- Always visible — no toggle or collapsible section
- Visual separator: labeled divider heading "Reporter Information (Optional)" with horizontal rule
- Field order: Source Type (dropdown), Reporter Name (text), Reporter Phone (text)
- Only shown to operators and admins — enforcers do NOT see reporter fields (they log incidents in the field but don't handle ticketing)

### Ticket Creation Trigger
- Source type is the trigger — if source_type is selected, a ticket is created
- Reporter name and phone are optional extras (nullable on Ticket model)
- If name or phone is filled but source_type is blank, validation requires source_type (prevents orphaned reporter data)
- All 7 incident types support ticket creation (polymorphic morph already set up)
- When no reporter fields are filled, incident saves normally with no ticket — existing behavior unchanged

### Source Type Selection
- Standard dropdown select (consistent with barangay/operator selects in the form)
- Full descriptive labels: "CCTV Monitoring", "Public Report", "Responder Report", "Barangay Report"
- Maps to enum values: cctv, public, responder, barangay

### Success Feedback
- Enhanced flash message when ticket is created: "Incident logged successfully. Ticket NVT-XXXXXX created."
- No link to ticket detail (page doesn't exist until Phase 18) — plain text tracking number
- When no ticket created: keep existing "Incident logged successfully." message unchanged — no mention of tickets

### Review Step
- Step 5 (Review) includes a "Reporter & Ticket" section showing filled reporter fields
- If no reporter info provided, show "No reporter — no ticket will be created"

### Claude's Discretion
- Exact field widths and responsive layout within Step 2
- Phone input formatting/mask (if any)
- FormRequest validation rule implementation details
- How IncidentService integrates TicketService call (inline vs separate method)

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Form architecture
- `resources/js/components/IncidentForm/IncidentForm.vue` — Root form component with 5-step stepper and useForm() submission
- `resources/js/components/IncidentForm/SharedFields.vue` — Step 2 component where reporter fields will be added
- `resources/js/components/IncidentForm/FormReview.vue` — Step 5 review component that needs reporter section
- `resources/js/components/IncidentForm/types.ts` — IncidentFormData type definition that needs reporter fields

### Backend submission chain
- `app/Http/Controllers/IncidentController.php` — Store method (calls IncidentService, sets flash data)
- `app/Http/Requests/Incident/StoreIncidentRequest.php` — Validation rules (needs reporter field rules)
- `app/Services/IncidentService.php` — Core service with store(), mapPayload(), handlePhotos() — ticket creation integrates here

### Ticket layer (Phase 16 output)
- `app/Services/TicketService.php` — create(Model $incident, array $data, User $actor) method ready to call
- `app/Models/Ticket.php` — Polymorphic model with fillable reporter fields
- `app/Enums/TicketSourceType.php` — Enum with cctv, public, responder, barangay values

### Existing patterns
- `resources/js/pages/admin/barangays/Index.vue` — FormField component usage pattern
- `docs/unified_entry_form_spec.md` — Full field matrix and UX rules for the incident form

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `FormField` component: Label + input + error display wrapper — use for all 3 reporter fields
- `useForm()` from Inertia: Already manages form state in IncidentForm.vue — add reporter fields to form data
- `TicketService::create()`: Accepts polymorphic incident model + data array + actor — ready to call from IncidentService
- `TrackingNumberService`: Auto-generates NVT-XXXXXX — called internally by TicketService::create()
- `TicketSourceType` enum: Has label() method for display — use for dropdown options

### Established Patterns
- Form validation via StoreIncidentRequest with conditional rules per incident_type — extend with conditional reporter rules
- Flash messages via `back()->with('success', ...)` in IncidentController — extend message string
- Wayfinder route generation for form submission — no changes needed
- Step 2 SharedFields uses FormField components with v-model bindings to parent form

### Integration Points
- `IncidentService::store()` — After creating incident model, conditionally call TicketService::create() if source_type is present
- `IncidentController::store()` — Flash message needs tracking number from ticket (returned by service)
- `IncidentForm.vue` — Add 3 fields to useForm() initial data
- `SharedFields.vue` — Add reporter section with conditional rendering based on user role
- `FormReview.vue` — Add reporter info display section
- `types.ts` — Extend IncidentFormData with source_type, reporter_name, reporter_phone

</code_context>

<specifics>
## Specific Ideas

No specific requirements — follow existing form patterns and component conventions.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 17-incident-form-extension*
*Context gathered: 2026-03-16*
