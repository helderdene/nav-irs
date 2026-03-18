# Phase 22: Category & Type Admin - Context

**Gathered:** 2026-03-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Admin CRUD pages for incident categories and incident types. Single combined tree page with slide-over forms, drag-and-drop reordering, role permissions, type cloning, icon/color pickers. Field schema editing is read-only here -- the visual Field Builder is Phase 23.

</domain>

<decisions>
## Implementation Decisions

### Page Structure
- Single combined tree page at `/admin/incident-types` showing categories as collapsible sections with types nested inside
- All categories expanded by default (only 3 categories, ~7 types -- fits on one screen)
- Single sidebar link "Incident Types" under Admin section (not separate Categories + Types links)
- No usage counts displayed per category/type -- clean tree without numbers
- Deactivated types appear grayed out with "Inactive" badge in the tree (visible but dimmed, not hidden from admin)

### Form Display
- Slide-over panel (right side) for create/edit forms -- keeps tree visible for context
- Category slide-over: name, icon picker, color picker (no description field per Phase 21 decision)
- Type slide-over: name, description, icon picker, category dropdown, roles checkboxes, doc_number_suffix, doc_number_module, read-only field schema preview
- Read-only field schema preview at bottom of type slide-over showing field key, type, and required status
- Disabled "Configure Fields" button with "Field builder coming soon" tooltip (placeholder for Phase 23)

### Type Row Actions
- Three inline actions per type row: Edit (opens slide-over), Clone (creates copy), Toggle active/inactive (switch)
- Category row actions: Edit (opens slide-over), Delete (with guard)
- Delete guard on categories: block deletion if category has types, show message "Cannot delete -- move or remove types first" (FK restrict enforced at DB level)

### Reordering
- Drag-and-drop for both categories and types (drag handles always visible, no toggle mode)
- Categories: drag entire category blocks to reorder among other categories
- Types: drag within category only (move between categories via Edit slide-over category dropdown)
- Auto-save on drop -- PATCH immediately, toast confirmation
- Separate endpoints: `PATCH /admin/categories/reorder` and `PATCH /admin/incident-types/reorder`, each receiving ordered array of IDs
- Optimistic UI with revert on API failure + error toast
- Requires adding a drag-and-drop library (vuedraggable or @vueuse/integrations sortable)

### Icon Picker
- Shared reusable `IconPicker.vue` component used by both category and type forms
- Searchable grid dropdown: ~20 curated suggested icons at top, search loads dynamically from full Lucide set
- Curated set bundled upfront; full Lucide icons loaded on-demand when searching (keeps bundle small)
- Curated icons relevant to government/incident types: Shield, Leaf, Headset, Car, AlertTriangle, Trash2, Zap, Camera, FileText, MapPin, Siren, Flame, Building2, Users, Phone, Eye, Clock, Flag, Scale, Heart

### Color Picker
- Preset palette swatches grid (~10-12 Tailwind color keys: red, orange, yellow, green, blue, purple, gray, slate, amber, emerald, sky, rose)
- Live preview showing how selected color looks as a category header/badge
- Stored as Tailwind key string (e.g. 'blue') per Phase 21 decision
- Types inherit color from parent category -- no separate color field on types

### Type Cloning
- Clone button on each type row (including deactivated types)
- One-click clone with no confirmation dialog
- Clone creates copy immediately in same category, then opens slide-over pre-filled for admin to rename
- Cloned fields: name ("Copy of [Original]"), description, icon, allowed_roles, field_schema (deep copy), category (same), is_active=true
- Not cloned: slug (auto-generated from new name), doc_number_suffix (blank), doc_number_module (blank), sort_order (appended at end)
- Clone stays in same category; admin changes category via Edit slide-over if needed
- Deactivated types can be cloned; clone starts as active
- Field schema is read-only in clone slide-over (editable only in Phase 23 Field Builder)

### Claude's Discretion
- Controller structure and route naming conventions
- Form Request validation rule details
- Drag-and-drop library choice (vuedraggable vs alternatives)
- Toast notification implementation
- Slide-over animation and responsive behavior
- Icon grid layout and spacing
- Policy class structure for authorization
- Test strategy and coverage scope

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Phase 21 Models & Services
- `app/Models/IncidentCategory.php` -- Category model with fillable, scopes (ordered, withActiveTypes), soft deletes
- `app/Models/IncidentType.php` -- Type model with fillable, casts (field_schema, allowed_roles, is_active), auto-slug, scopes (active, ordered), soft deletes
- `app/Models/Incident.php` -- Incident model for understanding usage context (not modified in this phase)
- `app/Services/FieldSchemaValidator.php` -- field_schema JSON format and validation rules (for read-only preview rendering)
- `database/seeders/IncidentTypeSeeder.php` -- 3 categories + 7 types with full field_schema definitions (reference data)

### Existing Admin CRUD Patterns
- `app/Http/Controllers/Admin/UserController.php` -- SORTABLE_COLUMNS, filter validation, Inertia render, store/update/destroy pattern
- `app/Http/Controllers/Admin/BarangayController.php` -- Simpler CRUD controller pattern
- `app/Http/Requests/Admin/StoreBarangayRequest.php` -- Array-based validation rules pattern
- `resources/js/pages/admin/users/Index.vue` -- DataTable + modal CRUD pattern, Wayfinder imports, useForm
- `resources/js/pages/admin/barangays/Index.vue` -- Simpler admin page pattern

### Navigation & Layout
- `resources/js/components/AppSidebar.vue` -- Sidebar nav sections with permissions filtering, icon usage
- `resources/js/layouts/app/AppLayout.vue` -- Admin layout with breadcrumbs and action slot

### Prior Phase Context
- `.planning/phases/21-schema-foundation/21-CONTEXT.md` -- All Phase 21 decisions on models, field_schema format, photo handling

### Requirements
- `.planning/REQUIREMENTS.md` -- CAT-01, CAT-02, CAT-03, TYPE-01, TYPE-02, TYPE-03, TYPE-04, TYPE-05

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `DataTable.vue` + `DataTablePagination.vue` -- TanStack Vue Table wrapper (not used here since tree view replaces table)
- `FilterBar.vue` -- Dynamic filter bar (may not be needed for tree view)
- `FormField.vue`, `FormSelect.vue` -- Form input components with validation error display
- `Dialog` components from shadcn/ui -- For delete confirmation dialogs
- `CardActionMenu.vue` -- Three-dot dropdown menu pattern (alternative reference, but inline actions chosen instead)
- `useTableFilters()` composable -- Filter state management (reference for URL sync pattern)
- `FormCombobox.vue` -- Existing combobox component (reference for searchable inputs like icon picker)

### Established Patterns
- Modal-based CRUD with `useForm()` from Inertia -- Adapt to slide-over pattern instead of modals
- Wayfinder action imports for type-safe routes -- Use same pattern for new admin routes
- SORTABLE_COLUMNS constant on controllers -- Security pattern for validated sort params
- Deactivate-only pattern (Department model) -- Same pattern for IncidentType is_active toggle
- FK restrict pattern (departments) -- Same pattern for category delete protection
- Admin sidebar permissions filtering -- Add new item with `permissions: ['admin']`

### Integration Points
- `AppSidebar.vue` -- Add "Incident Types" link to Admin section
- `routes/web.php` -- Add admin routes for categories and incident types
- Phase 23 -- Field Builder will add editable field schema UI, replacing the disabled placeholder button

</code_context>

<specifics>
## Specific Ideas

No specific requirements -- open to standard approaches

</specifics>

<deferred>
## Deferred Ideas

- Visual Field Builder for editing field_schema -- Phase 23 (placeholder button added in Phase 22)
- Listing column display configuration -- Phase 25
- Dynamic sidebar navigation from database categories -- Phase 25

</deferred>

---

*Phase: 22-category-type-admin*
*Context gathered: 2026-03-18*
