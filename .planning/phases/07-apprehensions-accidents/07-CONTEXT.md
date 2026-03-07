# Phase 7: Apprehensions & Accidents - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Index pages for viewing, editing, filtering, and exporting formal apprehensions and vehicular/emergency accidents. Creation is already handled by the Phase 5 unified incident entry form. Covers APPR-01 through APPR-08 and ACCD-01 through ACCD-06 (index/edit/filter/export aspects only — creation fields already built in Phase 5).

</domain>

<decisions>
## Implementation Decisions

### Page structure
- Two separate pages: `/apprehensions` and `/accidents` (not tabbed — they're distinct incident types unlike With/Without OVR violations)
- Each page has its own sidebar link with individual badge count (flat links, no parent grouping)
- Row clicks do NOT open view modal — only eye icon does (consistent with Phase 4/6)
- Photo labels: "Scene Photo" and "OVR Photo" (consistent with unified form labels, not model collection names)

### Table columns — Apprehensions
- Columns: Doc #, Date, Violation Type, Vehicle Type, Plate #, CTPMO Officer, OVR #, Operator, Actions
- Location, time, and notes visible in view modal only (not in table)
- Sortable: Doc #, Date, Violation Type, Vehicle Type, Plate #, OVR #
- Not sortable: CTPMO Officer, Operator, Actions

### Table columns — Accidents
- Columns: Doc #, Date, Party Type (StatusBadge), Vehicles Involved, Location, Barangay, Operator, Actions
- Party Type renders as StatusBadge with color coding: Individual (blue), Pedestrian (orange), Passenger (purple)
- Time, OVR #, and notes visible in view modal only
- Sortable: Doc #, Date, Party Type
- Not sortable: Vehicles Involved, Location, Barangay, Operator, Actions

### Filters — Apprehensions
- Date From, Date To, Violation Type dropdown, Barangay dropdown
- Violation Type uses same 21 types from ApprehensionFields.vue (Back Ride No Helmet, Substandard Helmet, No Helmet, etc.)

### Filters — Accidents
- Date From, Date To, Barangay dropdown, Party Type dropdown
- Party Type options: Individual, Pedestrian, Passenger

### Export
- Apprehensions export: `Apprehensions_YYYY-MM-DD.xlsx` — exports filtered data, columns match table
- Accidents export: `Accidents_YYYY-MM-DD.xlsx` — exports filtered data, columns match table
- Uses Maatwebsite/Excel (already installed from Phase 4)

### Edit modal — Apprehensions
- All fields editable except doc_number (read-only)
- Editable: violation_type, vehicle_type, plate_number, ctpmo_name, ovr_number, apprehension_date, time, location, barangay, operator, notes
- Time field included in edit modal
- Photos: add-only (existing photos cannot be removed, per COMP-04)
- 2-column grid layout on desktop, 1-column on mobile (Phase 4/6 pattern)

### Edit modal — Accidents
- All fields editable except doc_number (read-only)
- Editable: party_type, vehicles_involved, accident_date, time, location, barangay, operator, ovr_number, notes
- Time field included in edit modal
- Photos: add-only
- 2-column grid layout

### View modals
- Both modules show all fields from the model (comprehensive detail view)
- 2-column key-value layout matching Phase 4/6
- Inline photo thumbnails (120-150px) with lightbox on click
- Edit button at bottom

### Claude's Discretion
- Edit modal field ordering within the 2-column grid
- StatusBadge color choices for party type variants (blue/orange/purple suggested but flexible)
- Loading/empty states
- Flash message text for edit/export actions
- Pagination default (25 rows per Phase 4/6 pattern)
- Photo lightbox implementation details
- View modal field ordering

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **Apprehension model** (`app/Models/Apprehension.php`): Fully defined with fillable, casts (apprehension_date), relationships (barangay, operator, creator), media collections (apprehension_photo, ovr_photo), activity logging
- **Accident model** (`app/Models/Accident.php`): Fully defined with fillable, casts (accident_date, AccidentPartyType enum), relationships (barangay, operator, creator), media collections (photo, ovr_photo), activity logging
- **AccidentPartyType enum** (`app/Enums/AccidentPartyType.php`): Individual, Pedestrian, Passenger
- **ApprehensionFields.vue** (`resources/js/components/IncidentForm/TypeFields/`): 21 violation types, 12 vehicle types already defined — reuse these lists for filter dropdowns
- **AccidentFields.vue** (`resources/js/components/IncidentForm/TypeFields/`): Party type options already defined
- **ViolationController + violations/Index.vue**: Phase 6 reference implementation for controller + index page pattern (closest analog)
- **DataTable + DataTablePagination + FilterBar + useTableFilters**: All shared components proven in Phases 4/6
- **StatusBadge**: CVA variants — needs new party type variants (individual, pedestrian, passenger)
- **FormField, FormSelect, FormDateInput, FormTimeInput, FormTextarea**: Form wrappers for edit modal
- **Dialog, DialogContent, DialogHeader, etc.**: shadcn-vue dialog for view/edit modals
- **DocumentNumberService**: Generates doc numbers with -R suffix (apprehensions) and -MA suffix (accidents)

### Established Patterns
- **Controller pattern**: ViolationController with index (paginated + filtered), update, export methods — replicate for both modules
- **Inertia page props**: Paginated data + filter options (barangays, operators, types) passed as props
- **useTableFilters composable**: URL-synced filter state with debounced search
- **Export pattern**: Maatwebsite Excel export class, download triggered via GET with filter params
- **Wayfinder route functions**: TypeScript-safe route imports for controller actions
- **Gate::authorize()**: Authorization pattern (no $this->authorize())
- **Photo upload in edit modal**: File input with `router.post` + `_method: 'put'` for multipart form data (Phase 6 pattern)
- **Lightbox**: Simple Dialog with transparent bg, max-w-4xl, object-contain image (Phase 6 pattern)

### Integration Points
- **`routes/web.php` lines 31-32**: Replace placeholder `Route::inertia` with controller routes for both modules
- **`HandleInertiaRequests.php`**: Badge counts already wired — `accidents` and `apprehensions` counts exist
- **`resources/js/pages/modules/`**: New `apprehensions/Index.vue` and `accidents/Index.vue` pages
- **AppSidebar.vue lines 69-77**: Sidebar links already exist — update hrefs if needed
- **Highlight-pulse**: Already set up in DataTable — unified form redirect will highlight new records

</code_context>

<specifics>
## Specific Ideas

- 21 violation types for apprehensions (same as violations): Back Ride No Helmet, Substandard Helmet, No Helmet, No Helmet and No License, DTS, Illegal Parking, Double Parking, One Way Violation, Counterflow, Obstruction, No Sticker, Expired Sticker, No License, Illegal Truck Ban, Illegal Passenger Boarding, No Entry, Trespassing, Reckless Driving, Unattended Vehicle, Illegal Vendor, Other
- 12 vehicle types: Single Motor, Private Vehicle (Car), Private Vehicle (SUV/Van), Tricycle, E-Trike, Pedicab, L300/Multicab, Truck, PUV/Bus, Bicycle, E-Bike, Other
- Party type display: Individual (blue badge), Pedestrian (orange badge), Passenger (purple badge)
- Follow Phase 6 Traffic Violations Index.vue as structural template — same patterns for sorting, pagination, modals, export
- Both modules follow the same controller + index page + export pattern but are completely independent (no shared tabs or routes)

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 07-apprehensions-accidents*
*Context gathered: 2026-03-08*
