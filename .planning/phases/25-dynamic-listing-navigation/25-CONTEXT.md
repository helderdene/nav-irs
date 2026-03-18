# Phase 25: Dynamic Listing & Navigation - Context

**Gathered:** 2026-03-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Replace the 7 separate hardcoded module listing pages and the static sidebar "Monitoring" section with a unified dynamic incident listing page (one per type) and database-driven sidebar navigation. Old module pages and routes are removed. Export buttons deferred to Phase 26.

</domain>

<decisions>
## Implementation Decisions

### Page Structure & Routing
- Per-type routes: each incident type gets `/incidents/{slug}` (e.g., `/incidents/violation-with-ovr`)
- Per-type pages only — no combined "All Incidents" view
- Old 7 module listing pages and routes removed entirely in Phase 25 (historical data in legacy tables inaccessible until Phase 27 migration — acceptable since system is pre-launch)
- View-only listing — no inline editing; Edit button navigates to `/incidents/{id}/edit` (Phase 24 dynamic form, pre-filled)
- Row click opens read-only view modal (same pattern as current module pages)
- Each listing page has a "+ New [Type Name]" button in page header navigating to `/incidents/create?type={slug}` with type pre-selected

### Dynamic Columns & Display
- Table columns: shared columns (doc#, date, location, barangay, operator) + first 3-4 non-photo custom fields from field_schema in sort_order
- Remaining custom fields visible only in the view modal
- All custom field values render as plain text in table cells — checkbox as "Yes"/"No", dates formatted, select/combobox show value string
- Long text values (textarea, notes) truncated at ~50 chars with ellipsis in table cells; full text in view modal
- Sorting on shared columns only (doc_number, date, location, barangay, operator) — custom field columns are display-only, not sortable
- Filtering: date range, barangay dropdown, operator dropdown, text search across doc_number + location + custom_fields JSON — no per-custom-field filter dropdowns

### View Modal Layout
- Two sections in 2-column grid: "Incident Info" (shared fields) + "[Type Name] Details" (all custom fields in schema sort_order)
- Photos section below custom fields (thumbnails with lightbox on click)
- Ticket section at bottom if incident has an associated ticket: tracking number, status badge, department, "View Ticket" link
- Edit and Delete buttons in modal footer

### Sidebar Navigation
- Replace the static "Monitoring" section entirely with dynamic categories from database
- Category headers show Lucide icon + name, tinted with admin-configured Tailwind color
- Type items show Lucide icon (inheriting category color tint) + name + badge count
- Badge counts loaded via shared Inertia prop (HandleInertiaRequests) — incident count per type_id queried on every request (~10 rows, trivial)
- Categories/types loaded from database on every request via HandleInertiaRequests (no caching needed at ~3 categories / ~7 types scale)
- All category sections always expanded (no collapsible toggle) — fits on one screen
- Types filtered by user role (allowed_roles on IncidentType) — categories with zero visible types hidden
- Sidebar ordering respects admin-configured sort_order for both categories and types

### Mobile Card View
- Card header: doc_number + formatted date
- Card body: first 2 non-photo custom fields from field_schema (label: value format)
- Card footer: barangay + operator + three-dot action menu
- Tapping a card opens the same view modal (full-screen sheet style on mobile)
- Mobile sort dropdown: same shared-column sort options as desktop (doc#, date, location, barangay, operator)
- Mobile filter bar: collapses into filter icon button with active filter count badge; tapping opens bottom sheet with all filter controls
- Card action menu: View, Edit, Delete only (no ticket actions — Phase 26)
- Floating action button on mobile: "+ New [Type]" navigating to `/incidents/create?type={slug}`

### Export
- No export buttons in Phase 25 — deferred to Phase 26 (SVC-02)

### Claude's Discretion
- Controller structure and route naming conventions
- Single Vue page component with dynamic props vs multiple approaches
- useTableFilters composable adaptation for dynamic filters
- FilterBar component changes for the new filter set
- DataTable column definition generation from field_schema
- View modal component architecture (shared vs per-section components)
- Backend query strategy for text search across custom_fields JSON
- Pagination defaults and per_page options
- Delete confirmation and soft-delete handling
- Form Request validation for filter/sort params
- Test strategy and coverage scope

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Current Module Listing Pages (Being Replaced)
- `resources/js/pages/modules/violations/Index.vue` — Hardcoded listing with tab view (With OVR / Without OVR), column defs, filter configs, view/edit/delete modals, card slot
- `resources/js/pages/modules/accidents/Index.vue` — Module listing pattern with party_type column, photo lightbox
- `resources/js/pages/modules/apprehensions/Index.vue` — Module listing with enforcer name column
- `resources/js/pages/modules/cctv-requests/Index.vue` — Module listing with approval workflow columns (status, result, approved_by)
- `resources/js/pages/modules/electrical-incidents/Index.vue` — Minimal module listing
- `resources/js/pages/modules/waste-disposals/Index.vue` — Module listing with cleanup tracking columns
- `resources/js/pages/modules/reports/Index.vue` — Report card grid (NOT a listing table — reference only)

### Current Module Controllers (Being Replaced)
- `app/Http/Controllers/ViolationController.php` — SORTABLE_COLUMNS, filtered() scope, eager loading, media URL through(), Inertia render pattern
- `app/Http/Controllers/AccidentController.php` — Same index() pattern
- `app/Http/Controllers/ApprehensionController.php` — Same index() pattern
- `app/Http/Controllers/CctvRequestController.php` — Same index() pattern with approval actions
- `app/Http/Controllers/WasteDisposalController.php` — Same index() pattern
- `app/Http/Controllers/ElectricalIncidentController.php` — Same index() pattern

### Reusable Components
- `resources/js/components/DataTable.vue` — TanStack Vue Table wrapper with desktop table + mobile card slot, sort dropdown, empty/loading states, row highlight
- `resources/js/components/DataTablePagination.vue` — Pagination with query string preservation
- `resources/js/components/FilterBar.vue` — Dynamic filter bar (date, select, search types)
- `resources/js/components/CardActionMenu.vue` — Three-dot dropdown menu for card actions
- `resources/js/components/FloatingActionButton.vue` — Mobile FAB component
- `resources/js/components/PhotoUpload.vue` — Photo display/lightbox reference

### Sidebar & Layout
- `resources/js/layouts/app/AppSidebarLayout.vue` — Main layout with sidebar, currently has static nav sections including "Monitoring"
- `resources/js/components/DynamicIcon.vue` — Dynamic Lucide icon component (renders icon by name string from DB)

### Dynamic System (Phase 21-24 Foundation)
- `app/Models/Incident.php` — Unified model with custom_fields JSON, shared columns, morphMany Ticket, single 'photos' media collection
- `app/Models/IncidentType.php` — field_schema JSON cast, allowed_roles, is_active, slug, category relationship, active/ordered scopes
- `app/Models/IncidentCategory.php` — Category model with icon, color, sort_order, withActiveTypes scope, ordered scope
- `app/Services/FieldSchemaValidator.php` — 8 valid field types, schema structure reference
- `app/Http/Middleware/HandleInertiaRequests.php` — Shared props (auth, moduleCounts) — needs sidebarCategories + incidentCounts additions

### Composables & Utilities
- `resources/js/composables/useTableFilters.ts` — Filter state management, debounced router navigation, clear filters
- `resources/js/types/admin.ts` — AdminIncidentType and FieldSchemaEntry TypeScript interfaces

### Prior Phase Contexts
- `.planning/phases/21-schema-foundation/21-CONTEXT.md` — Unified Incident model, field_schema format, photo handling, shared fields as columns + custom_fields JSON
- `.planning/phases/22-category-type-admin/22-CONTEXT.md` — Category tree page, icon/color pickers, DynamicIcon component, sidebar patterns
- `.planning/phases/23-custom-field-builder/23-CONTEXT.md` — Field builder page, field_schema structure
- `.planning/phases/24-dynamic-incident-form/24-CONTEXT.md` — Dynamic form, type selector with category grouping, transition/coexistence decisions

### Requirements
- `.planning/REQUIREMENTS.md` — LIST-01 (dynamic columns), LIST-02 (dynamic sidebar), LIST-03 (filtering/sorting/pagination)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `DataTable.vue` — TanStack Vue Table wrapper with #card slot for mobile, sort dropdown, empty/loading states — core component, generate column defs dynamically from field_schema
- `DataTablePagination.vue` — Pagination with query string preservation — reuse as-is
- `FilterBar.vue` — Dynamic filter bar accepting FilterConfig[] — adapt for shared-column filters + search
- `CardActionMenu.vue` — Three-dot action menu — reuse for View/Edit/Delete actions
- `FloatingActionButton.vue` — Mobile FAB component — reuse with type-specific label
- `DynamicIcon.vue` — Renders Lucide icon by name string from database — use in sidebar and listing headers
- `useTableFilters` composable — Filter state management with debounced navigation — adapt for new filter set
- Static Tailwind colorClasses map pattern (Phase 22) — Reuse for sidebar icon color tinting

### Established Patterns
- SORTABLE_COLUMNS constant on controllers for validated sort params
- Model `filtered()` scope for building WHERE clauses from filter params
- `data.through()` for adding computed fields (media URLs) to paginated results
- `useForm()` from Inertia for form state management (delete confirmation)
- Router.get() with preserveState/preserveScroll for filter/sort navigation
- Row highlight via flash.highlight prop with smooth scroll animation
- Reka UI Sheet/Dialog components for modals

### Integration Points
- `HandleInertiaRequests` middleware — Add `sidebarCategories` (categories with nested active types) and `incidentCounts` (incident count per type_id) shared props
- `AppSidebarLayout.vue` — Replace static "Monitoring" section with dynamic categories/types from shared props
- `routes/web.php` — Add `GET /incidents/{incidentType:slug}` route, remove old module routes
- `/incidents/create?type={slug}` — Phase 24 form accepts type pre-selection via query param
- `Incident` model — Add `filtered()` scope for listing queries
- Old module controllers — Remove after new dynamic listing controller is in place

</code_context>

<specifics>
## Specific Ideas

- Badge counts keyed by incident_type_id in shared Inertia prop, sidebar maps type.id to count
- Category icon tinted with admin-configured Tailwind color — types inherit parent category's color tint
- Mobile view modal renders as full-screen bottom sheet
- Mobile filter bottom sheet with "Clear" and "Apply" buttons
- Text search queries custom_fields JSON via MySQL JSON functions or LIKE for cross-field search
- "+ New [Type Name]" button pre-selects type in Phase 24 form wizard via query param

</specifics>

<deferred>
## Deferred Ideas

- Report exports with dynamic columns for any incident type — Phase 26 (SVC-02)
- Dashboard analytics adaptation for unified Incident model — Phase 26 (SVC-01)
- Ticketing integration for dynamic types (Create Ticket action) — Phase 26 (SVC-03)
- Data migration from 7 legacy tables to unified incidents table — Phase 27 (MIG-01)
- Old model/controller/component cleanup — Phase 27
- Configurable show_in_list flag per field in field_schema — future enhancement if needed
- Per-custom-field dropdown filter generation — future enhancement
- Custom field column sorting via JSON_EXTRACT — future enhancement if dataset grows
- "All Incidents" combined view across types — future enhancement

</deferred>

---

*Phase: 25-dynamic-listing-navigation*
*Context gathered: 2026-03-18*
