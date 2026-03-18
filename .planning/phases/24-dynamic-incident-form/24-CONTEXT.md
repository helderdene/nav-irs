# Phase 24: Dynamic Incident Form - Context

**Gathered:** 2026-03-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Replace the hardcoded incident form (7 TypeField components, hardcoded TypeSelector, hardcoded photo slots, hardcoded validation) with a schema-driven dynamic form that reads field definitions from the database. The form stores to the unified Incident model (not the 7 legacy tables). Old form code, old listing pages, and old sidebar links remain until Phase 25 (listings) and Phase 27 (cleanup).

</domain>

<decisions>
## Implementation Decisions

### Type Selector Redesign
- Grouped cards layout: category headers (icon + name + color accent) with type cards nested below
- Category headers get a subtle left border or background tint using admin-configured Tailwind color
- Type card icons use their parent category's color (not uniform blue)
- Selected type card uses the standard blue border + ring (not category color) for clear selection state
- Each type card shows: Lucide icon (from DB), name, and description (from DB)
- Categories and types ordered by admin-configured sort_order
- Categories with zero visible types (all deactivated or role-filtered) are hidden entirely
- Desktop: grouped 3-column grid cards under category headers
- Mobile: collapsible accordion sections per category, first one expanded, types as stacked list items

### Form Step Structure
- 4-step wizard: Type → Info → Details → Submit
- Step 1 (Type): Dynamic type selector with category grouping
- Step 2 (Info): Shared fields (date, time, location, barangay, operator, notes, reporter info) -- same as current SharedFields.vue
- Step 3 (Details): Dynamic custom fields from field_schema (non-photo fields only)
- Step 4 (Submit): Photo uploads (photo-type fields from schema) + review summary + submit button
- If a type has zero custom fields (non-photo), skip step 3 automatically -- stepper shows 3 steps
- If a type has zero photo fields, step 4 shows review + submit only (no empty photo section) -- step label changes from "Photos & Review" to "Review"
- Step labels: Type, Info, Details, Submit

### Dynamic Field Layout
- Smart 2-column grid: short fields (text, number, select, date, checkbox) render in 2-column grid on desktop
- Textarea fields span full width
- All fields render in field_schema sort_order
- Single column on mobile

### Client-Side Validation
- Required custom fields validated on Next button click (before step transition)
- Same error banner pattern as current step validation (red box listing missing fields)
- Validation reads required flag from field_schema for each field

### Transition & Coexistence
- Phase 24 replaces the existing incident form entirely at /incidents/create
- New form stores to unified Incident model (incidents table with custom_fields JSON)
- Old 7-table listing pages remain functional for historical data
- Old sidebar module links (CCTV Requests, Violations, etc.) remain as-is until Phase 25
- After submit, redirect to Dashboard with success toast
- Ticket creation stays: reporter info section preserved, tickets morph to Incident model

### Controller Data
- Controller passes: operators, barangays, categories with nested active types (including field_schema), sourceTypeOptions
- No hardcoded reference data lists (caseTypes, enforcerNames, violationTypes) -- all options come from field_schema
- Document number generated via DocumentNumberService.generateForType(IncidentType) on the backend

### Enforcer Auto-Fill
- Add optional `auto_fill_enforcer: true` property to field_schema entries
- If field has this flag AND logged-in user has enforcer role, pre-fill with their name
- Admin can toggle this in the field builder (Phase 23 field builder gets a checkbox for combobox/text fields)
- Seeded types with ctpmo_name/enforcer_name fields get this flag set to true

### Review Step Display
- Two sections: "Incident Info" (shared fields) + "[Type Name] Details" (custom fields in schema sort_order)
- Photo thumbnails shown below custom fields section
- Each section has an "Edit" button linking back to the relevant step
- Checkbox fields display as "Yes" / "No" text
- Section header uses dynamic type name: e.g., "Violation w/ OVR Details"
- Reporter info shown in Incident Info section (if filled)

### Claude's Discretion
- Dynamic field renderer component architecture (single component vs per-type renderers)
- Server-side validation rule generation from field_schema
- Backend service structure for storing to Incident model
- FormRequest class design for dynamic validation
- How to handle document number pre-generation for dynamic types
- Photo upload component adaptation for dynamic slots
- Exact error message wording for validation failures
- Test strategy and coverage scope

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Current Incident Form (Being Replaced)
- `resources/js/components/IncidentForm/IncidentForm.vue` -- Main 5-step wizard, hardcoded type routing, form state, step validation, submit flow
- `resources/js/components/IncidentForm/TypeSelector.vue` -- Hardcoded 7-type flat card grid with role filtering
- `resources/js/components/IncidentForm/SharedFields.vue` -- Shared fields layout (date, time, location, barangay, operator, notes, reporter info)
- `resources/js/components/IncidentForm/PhotoStep.vue` -- Photo upload step with slot-based uploads
- `resources/js/components/IncidentForm/FormStepper.vue` -- 5-step stepper with dynamic step 3 label
- `resources/js/components/IncidentForm/FormReview.vue` -- Hardcoded review display per type
- `resources/js/components/IncidentForm/types.ts` -- IncidentFormData, TypeConfigEntry, PhotoSlotDef types
- `resources/js/components/IncidentForm/TypeFields/*.vue` -- 7 hardcoded TypeField components (AccidentFields, ApprehensionFields, ElectricalFields, RequestFields, ViolationNoOvrFields, ViolationOvrFields, WasteFields)

### Backend (Being Replaced/Adapted)
- `app/Http/Controllers/IncidentController.php` -- Current create/store with hardcoded type lists, doc number pre-generation
- `app/Http/Requests/Incident/StoreIncidentRequest.php` -- Hardcoded shared + type-specific validation rules
- `app/Services/IncidentService.php` -- typeMap, mapPayload (7-type routing), handlePhotos (slot mapping), preGenerateDocNumbers

### Dynamic System (Phase 21-23 Foundation)
- `app/Models/IncidentType.php` -- field_schema JSON cast, allowed_roles, is_active, slug, category relationship, active/ordered scopes
- `app/Models/IncidentCategory.php` -- Category model with icon, color, sort_order, withActiveTypes scope
- `app/Models/Incident.php` -- Unified model with custom_fields JSON, shared columns, morphMany Ticket, single 'photos' media collection
- `app/Services/FieldSchemaValidator.php` -- 8 valid types (text, textarea, number, select, combobox, date, checkbox, photo), required keys, options validation
- `app/Services/DocumentNumberService.php` -- generateForType(IncidentType) method for dynamic doc numbers
- `database/seeders/IncidentTypeSeeder.php` -- Real field_schema examples for all 7 seeded types

### Existing Form Components (Reusable)
- `resources/js/components/FormField.vue` -- Text input with label, error, required indicator
- `resources/js/components/FormSelect.vue` -- Select dropdown with options
- `resources/js/components/FormCombobox.vue` -- Searchable combobox with allow_custom support
- `resources/js/components/FormTextarea.vue` -- Textarea with label and error
- `resources/js/components/FormDateInput.vue` -- Date input component
- `resources/js/components/PhotoUpload.vue` -- Multi-slot photo upload with preview
- `resources/js/components/ConfirmDialog.vue` -- Confirmation dialog

### Prior Phase Contexts
- `.planning/phases/21-schema-foundation/21-CONTEXT.md` -- field_schema format, 8 types, photo handling (single 'photos' collection with slot custom property), shared fields as columns + custom_fields JSON
- `.planning/phases/22-category-type-admin/22-CONTEXT.md` -- Category tree page, icon/color pickers, type CRUD, role permissions
- `.planning/phases/23-custom-field-builder/23-CONTEXT.md` -- Field builder page, dialog add/edit, dropdown options editor, vuedraggable

### Requirements
- `.planning/REQUIREMENTS.md` -- FORM-01 (dynamic field rendering), FORM-02 (dynamic validation), FORM-03 (dynamic type selector), FORM-04 (dynamic photo slots)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `FormField.vue`, `FormSelect.vue`, `FormCombobox.vue`, `FormTextarea.vue`, `FormDateInput.vue` -- Existing form input components map directly to field_schema types (text→FormField, select→FormSelect, combobox→FormCombobox, textarea→FormTextarea, date→FormDateInput)
- `PhotoUpload.vue` -- Multi-slot photo upload, already accepts dynamic slot definitions
- `FormStepper.vue` -- Step indicator component, needs adaptation for 4 steps and dynamic step count
- `ConfirmDialog.vue` -- Discard changes dialog, reusable as-is
- `vuedraggable v4.1.0` -- Already installed (Phase 22/23), not needed for this phase but available
- `vue-sonner` -- Toast notifications for success messages
- Wayfinder route generation -- Type-safe route functions for new/modified endpoints

### Established Patterns
- `useForm()` from Inertia for form state management with processing/errors
- Step-level client validation with error banner pattern (IncidentForm.vue validateStep())
- `forceFormData: true` on submit for file uploads
- Slide-fade transition between steps
- Escape key handler with dirty check and discard dialog
- SORTABLE_COLUMNS on controllers for validated sort params
- FormRequest with sharedRules() + typeRules() pattern (reference for dynamic rule generation)

### Integration Points
- `/incidents/create` route -- Existing route, controller swap from old to new
- `IncidentService` -- Needs new `storeIncident()` method (or new service) for unified Incident model
- `DocumentNumberService::generateForType()` -- Already exists from Phase 21 for dynamic doc numbers
- `TicketService::create()` -- Receives morphable model, Incident model already has morphMany Ticket
- `HandleInertiaRequests` middleware -- Shares auth data (roles) needed for enforcer auto-fill
- Spatie MediaLibrary -- Incident model registers 'photos' collection, media items tagged with slot custom property

</code_context>

<specifics>
## Specific Ideas

- Enforcer auto-fill uses explicit `auto_fill_enforcer: true` flag in field_schema, not key-name matching
- Photo fields from field_schema are extracted and rendered separately in step 4 (not inline with text fields)
- Category color accents on headers, category-colored icons on type cards, but blue selection ring stays universal
- Mobile type selector uses collapsible accordion sections per category

</specifics>

<deferred>
## Deferred Ideas

- Dynamic sidebar navigation from database categories -- Phase 25
- Dynamic listing pages for unified incidents -- Phase 25
- Dashboard analytics adaptation for unified Incident model -- Phase 26
- Report export adaptation for dynamic fields -- Phase 26
- Data migration from 7 tables to unified table -- Phase 27
- Old form/controller/service cleanup -- Phase 27
- Conditional field visibility (depends_on) -- Future Requirement FIELD-06
- Field-level help text and placeholders -- Future Requirement FIELD-08

</deferred>

---

*Phase: 24-dynamic-incident-form*
*Context gathered: 2026-03-18*
