# Phase 23: Custom Field Builder - Context

**Gathered:** 2026-03-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Visual field builder UI where admin users can define, order, and configure custom fields per incident type. This phase replaces the disabled "Configure Fields" placeholder from Phase 22 with a fully functional field management page. The builder manages the `field_schema` JSON on IncidentType -- it does NOT render actual incident forms (that's Phase 24).

</domain>

<decisions>
## Implementation Decisions

### Builder Location & Layout
- Dedicated full page at `/admin/incident-types/{id}/fields` -- not a slide-over or embedded in the type editor
- The existing "Configure Fields" button in the type slide-over becomes an Inertia visit link to this page
- Page header shows category breadcrumb: "← Incident Types / Traffic Enforcement" with the type's icon, name, and subtitle "Configure the fields operators fill in for this incident type"
- Compact single-line field rows: drag handle, field label, type badge, required badge, edit + delete buttons
- Empty state: centered message "No custom fields defined yet. Add fields to configure what operators fill in for this type." with prominent "+ Add First Field" button
- No live form preview panel -- the builder focuses on field management only (actual form rendering is Phase 24)
- Auto-save on each action (add, edit, delete, reorder) -- PATCH immediately, toast confirmation. Same pattern as Phase 22 drag-and-drop reorder

### Field Add/Edit Flow
- Dialog form for both add and edit -- click "+ Add Field" or edit icon opens a dialog
- Add dialog: type selector (dropdown), label input, key (auto-generated from label, editable), required toggle, type-specific fields
- Edit dialog: same dialog pre-filled with current values
- Key auto-generated as snake_case from label (matches existing seeded keys: violation_type, plate_number, etc.)
- Key is editable during creation but locked after creation (grayed out in edit dialog) -- prevents breaking existing incident data in custom_fields JSON
- Field type is changeable when editing, with warning if switching types that lose data (e.g., select → text drops options)
- Real-time validation prevents duplicate field keys within the same type (FieldSchemaValidator also enforces server-side)

### Dropdown Options Editor
- Inline list within the add/edit dialog -- appears below common fields when type is select or combobox
- Each option is a text input row with drag handle and delete button
- "+ Add Option" appends a new row at the bottom
- Drag-and-drop reordering of options via vuedraggable (same library as field list)
- At least 1 option required for select/combobox fields -- validation error if empty
- Empty/blank option values rejected -- auto-trim whitespace
- No warning when editing/removing options that may exist in historical data -- admin's responsibility, existing records keep their stored values
- Combobox fields show "Allow custom values" checkbox toggle below options list (maps to allow_custom in field_schema)

### Field Type Presentation
- Simple dropdown selector listing all 8 types with descriptive labels and small icons: Text, Text Area, Number, Dropdown (Select), Searchable Dropdown (Combobox), Date, Checkbox, Photo Upload
- Dialog dynamically shows/hides type-specific sections with smooth animated transition (options list + allow_custom appear only for select/combobox)
- Color-coded type badges in the field list rows: each type gets a distinct subtle color (text=gray, select=blue, photo=purple, number=green, etc.)
- Select/combobox rows show option count next to the type badge (e.g., "select · 21 opts")
- Required badge uses red color, optional uses gray

### Delete Confirmation
- Delete field requires confirmation dialog: "Delete field? Remove [Field Label] from this incident type?" with Cancel/Delete buttons

### Claude's Discretion
- Controller structure and route naming
- Exact badge color mapping per field type
- Dialog animation implementation
- Form Request validation rule details
- Test strategy and coverage scope
- Responsive behavior of the builder page

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Phase 22 Admin Page (Integration Point)
- `resources/js/pages/admin/incident-types/Index.vue` -- The tree page with "Configure Fields" disabled button placeholder (lines 675-739). This button becomes an Inertia visit link to the new field builder page.
- `app/Http/Controllers/Admin/IncidentTypeController.php` -- Existing controller with store/update/toggleActive/clone/reorder methods. The update() method already accepts field_schema in the request payload.

### Models & Validation
- `app/Models/IncidentType.php` -- IncidentType model with field_schema JSON cast, relationships, scopes
- `app/Services/FieldSchemaValidator.php` -- Valid field types (text, textarea, number, select, combobox, date, checkbox, photo), required keys (key, type, label, required, sort_order), conditional requirements (options for select/combobox, allow_custom for combobox)
- `app/Models/IncidentCategory.php` -- Category model for breadcrumb display (category name, icon, color)

### TypeScript Types
- `resources/js/types/admin.ts` -- AdminIncidentType and FieldSchemaEntry interfaces

### Existing Form Requests
- `app/Http/Requests/Admin/UpdateIncidentTypeRequest.php` -- Accepts field_schema as nullable array
- `app/Http/Requests/Admin/StoreIncidentTypeRequest.php` -- Store validation pattern

### Seeder (Field Schema Examples)
- `database/seeders/IncidentTypeSeeder.php` -- Real field_schema examples for all 7 existing types with text, textarea, select, combobox, date, checkbox, photo field definitions

### UI Components
- `resources/js/components/ui/sheet/` -- Reka UI Sheet components (reference for dialog pattern)
- `resources/js/components/ui/dialog/` -- Dialog components for field add/edit and delete confirmation
- Phase 22 uses vuedraggable v4.1.0 for drag-and-drop -- reuse for field and option reordering

### Prior Phase Contexts
- `.planning/phases/21-schema-foundation/21-CONTEXT.md` -- field_schema JSON format, 8 supported types, photo handling, validation rules
- `.planning/phases/22-category-type-admin/22-CONTEXT.md` -- Tree page structure, slide-over pattern, drag-and-drop reorder, icon/color picker

### Requirements
- `.planning/REQUIREMENTS.md` -- FIELD-01 (define custom fields), FIELD-02 (required/optional), FIELD-03 (display order), FIELD-04 (drag-and-drop reorder), FIELD-05 (dropdown options)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `vuedraggable v4.1.0` -- Already installed for Phase 22 category/type reordering. Reuse for field list and option list drag-and-drop
- Reka UI Dialog components -- For field add/edit dialog and delete confirmation
- `FormField.vue`, `FormSelect.vue` -- Form input components with validation error display
- `vue-sonner` -- Toast notifications for auto-save confirmations
- Wayfinder route generation -- Type-safe route functions for new field builder endpoint

### Established Patterns
- Auto-save on drag-and-drop with optimistic UI + revert on failure (Phase 22 pattern)
- Inertia `useForm()` for dialog form state management
- SORTABLE_COLUMNS constant on controllers for validated sort params
- Array-based validation rules in Form Requests
- Reka UI `:model-value/@update:model-value` convention for controlled components

### Integration Points
- Phase 22 "Configure Fields" disabled button → becomes Inertia visit link to `/admin/incident-types/{id}/fields`
- `IncidentTypeController::update()` already accepts field_schema -- field builder PATCHes the full schema on each change
- `FieldSchemaValidator` service validates schema structure server-side
- New Inertia page component at `resources/js/pages/admin/incident-types/Fields.vue`
- New route in `routes/web.php` for the field builder page

</code_context>

<specifics>
## Specific Ideas

No specific requirements -- open to standard approaches

</specifics>

<deferred>
## Deferred Ideas

- Conditional field visibility (depends_on rules) -- Future Requirement FIELD-06
- Field grouping/sections within a type's form -- Future Requirement FIELD-07
- Field-level help text and placeholder customization -- Future Requirement FIELD-08
- Live form preview in the builder -- Phase 24 handles actual form rendering
- Shared dropdown option sets across types -- potential future enhancement

</deferred>

---

*Phase: 23-custom-field-builder*
*Context gathered: 2026-03-18*
