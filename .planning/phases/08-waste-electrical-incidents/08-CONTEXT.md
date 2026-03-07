# Phase 8: Waste & Electrical Incidents - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Index pages for viewing, editing, filtering, and exporting illegal waste disposal incidents and electrical incidents. Creation is already handled by the Phase 5 unified incident entry form. Covers WAST-01 through WAST-07 and ELEC-01 through ELEC-06 (index/edit/filter/export aspects only -- creation fields already built in Phase 5).

</domain>

<decisions>
## Implementation Decisions

### Page structure
- Two separate pages: `/waste-disposals` and `/electrical-incidents` (not tabbed -- they're distinct incident types)
- Each page has its own flat sidebar link with individual badge count (no parent grouping)
- Row clicks do NOT open view modal -- only eye icon does (consistent with Phase 4/6/7)
- View (eye icon) and Edit (pencil icon) only -- no delete (deferred to Phase 11)

### Table columns -- Waste Disposals
- Columns: Doc #, Date, Location, Barangay, Action Taken (truncated), Cleanup (StatusBadge), Operator, Actions -- 8 columns
- Cleanup column renders as StatusBadge: "Cleaned" (green) if cleanup_at is set, "Pending" (orange) if null
- CENRO notes and photos visible in view modal only
- Sortable: Doc #, Date, Barangay, Cleanup
- Not sortable: Location, Action Taken, Operator, Actions

### Table columns -- Electrical Incidents
- Columns: Doc #, Date, Location, Barangay, Action Taken (truncated), Operator, Actions -- 7 columns
- Notes and photo visible in view modal only
- Sortable: Doc #, Date, Barangay
- Not sortable: Location, Action Taken, Operator, Actions

### Filters -- Waste Disposals
- Date From, Date To, Barangay dropdown, Cleanup Status dropdown (All / Cleaned / Pending)
- Cleanup status filter helps operators find incidents needing follow-up

### Filters -- Electrical Incidents
- Date From, Date To, Barangay dropdown
- Minimal filter set matching ELEC-05 requirement

### Waste cleanup tracking
- Dedicated StatusBadge column in table for at-a-glance cleanup status
- Edit modal: full datetime picker for cleanup_at (not a quick-action button) -- operator records exact time garbage truck arrived, can backfill
- CENRO notes: separate textarea in edit modal below Action Taken -- keeps CENRO-specific info isolated (matches model's cenro_notes column)

### Before/after photo display
- View modal: side-by-side comparison layout -- Before and After thumbnails next to each other, labeled
- Responsive: side-by-side on desktop (md:flex-row), stacked vertically on mobile (flex-col)
- Each thumbnail clickable for individual full-size lightbox (not gallery mode -- consistent with Phase 6/7)
- Edit modal: shows existing before/after thumbnails (if any) with upload input below each to add new photo
- Photos are add-only per COMP-04

### Edit modals
- Waste Disposals: incident_date, time, location, barangay, operator, action_taken, cenro_notes, cleanup_at (datetime), notes + before/after photo uploads
- Electrical Incidents: incident_date, time, location, barangay, operator, action_taken, notes + photo upload
- Doc number read-only in both
- 2-column grid on desktop, 1-column on mobile (Phase 4/6/7 pattern)

### Export
- Waste: `WasteDisposals_YYYY-MM-DD.xlsx` -- filtered data, columns match table
- Electrical: `ElectricalIncidents_YYYY-MM-DD.xlsx` -- filtered data, columns match table
- Uses Maatwebsite/Excel (already installed)

### Claude's Discretion
- Edit modal field ordering within the 2-column grid
- Loading/empty states for each page
- Flash message text for edit/export actions
- Pagination default (25 rows per Phase 4+ pattern)
- Photo lightbox implementation details
- View modal field ordering
- Action Taken truncation length (~40 chars + ellipsis per Phase 6 pattern)

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **WasteDisposal model** (`app/Models/WasteDisposal.php`): Fully defined with fillable, casts (incident_date, cleanup_at datetime), relationships (barangay, operator, creator), media collections (photo_before, photo_after), activity logging
- **ElectricalIncident model** (`app/Models/ElectricalIncident.php`): Fully defined with fillable, casts (incident_date), relationships (barangay, operator, creator), media collections (photo), activity logging
- **WasteFields.vue** (`resources/js/components/IncidentForm/TypeFields/`): Field definitions for unified form -- reuse field lists
- **ElectricalFields.vue** (`resources/js/components/IncidentForm/TypeFields/`): Field definitions for unified form -- reuse field lists
- **ApprehensionController + AccidentController**: Phase 7 reference implementation -- closest analog for simple module controllers
- **DataTable + DataTablePagination + FilterBar + useTableFilters**: All shared components proven in Phases 4/6/7
- **StatusBadge**: CVA variants -- needs new cleanup status variants (cleaned/pending)
- **FormField, FormSelect, FormDateInput, FormTimeInput, FormTextarea**: Form wrappers for edit modal
- **Dialog, DialogContent, DialogHeader**: shadcn-vue dialog for view/edit modals
- **DocumentNumberService**: Generates doc numbers (no suffix for waste, no suffix for electrical)

### Established Patterns
- **Controller pattern**: ApprehensionController/AccidentController with index (paginated + filtered), update, export methods
- **Inertia page props**: Paginated data + filter options (barangays) passed as props
- **useTableFilters composable**: URL-synced filter state with debounced search
- **Export pattern**: Maatwebsite Excel export class, download triggered via GET with filter params
- **Wayfinder route functions**: TypeScript-safe route imports for controller actions
- **Gate::authorize()**: Authorization pattern
- **Photo upload in edit modal**: File input with `router.post` + `_method: 'put'` for multipart form data (Phase 6/7 pattern)
- **Lightbox**: Simple Dialog with transparent bg, max-w-4xl, object-contain image (Phase 6/7 pattern)

### Integration Points
- **`routes/web.php`**: Replace placeholder `Route::inertia` with controller routes for both modules
- **`HandleInertiaRequests.php`**: Badge counts -- `waste_disposals` and `electrical_incidents` counts may already be wired
- **`resources/js/pages/modules/`**: New `waste-disposals/Index.vue` and `electrical-incidents/Index.vue` pages
- **AppSidebar.vue**: Sidebar links may already exist -- update hrefs if needed
- **Highlight-pulse**: Already set up in DataTable -- unified form redirect will highlight new records

</code_context>

<specifics>
## Specific Ideas

- Waste disposal is the only module with before/after photo comparison -- side-by-side display makes cleanup impact immediately visible
- Cleanup StatusBadge adds operational value: operators can quickly filter for "Pending" to find incidents needing follow-up
- Both modules are structurally simpler than violations/apprehensions -- fewer fields, no complex workflows
- Follow Phase 7 Apprehensions/Accidents as the structural template -- same controller + index page + export pattern but completely independent pages

</specifics>

<deferred>
## Deferred Ideas

None -- discussion stayed within phase scope

</deferred>

---

*Phase: 08-waste-electrical-incidents*
*Context gathered: 2026-03-08*
