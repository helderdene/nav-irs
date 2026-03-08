# Phase 6: Traffic Violations - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Index pages for viewing, editing, filtering, and exporting traffic violations — both with-OVR and without-OVR variants. Creation is already handled by the Phase 5 unified incident entry form. Covers VOVR-01 through VOVR-07 and VNOV-01 through VNOV-04 (index/edit/filter/export aspects only — creation fields already built in Phase 5).

</domain>

<decisions>
## Implementation Decisions

### Page structure
- Single `/violations` page with two tabs: "With OVR" and "Without OVR"
- Tabs sit above the filter bar — switching tabs resets filters
- Tab state stored in URL query parameter (`?tab=with-ovr` or `?tab=without-ovr`) for bookmarkability and refresh persistence
- Default tab: With OVR
- Single sidebar link "Traffic Violations" with sub-items showing separate badge counts per variant: "With OVR (N)" and "Without OVR (N)"

### Table columns — With OVR tab
- Columns: Doc #, Date, Violation Type, Vehicle Type, Plate #, Location, Enforcer, OVR #, Operator, Actions
- All columns sortable except Location and Actions (matching Phase 4 pattern)

### Table columns — Without OVR tab
- Columns: Doc #, Date, Violation Type, Vehicle Type, Plate #, Location, Outcome (StatusBadge), Action Taken (truncated), Operator, Actions
- Outcome renders as StatusBadge: Resolved (green), Unresolved (red), Pending (orange)
- Action Taken column shows truncated text (first ~40 chars + ellipsis)

### Row actions
- View (eye icon) and Edit (pencil icon) only — no delete (consistent with Phase 4; admin delete deferred to Phase 11)
- Clicking row does NOT open detail — only eye icon does

### Edit rules
- Doc number is read-only (auto-generated)
- All other fields editable
- Photos can be added but not removed (existing audit rule from COMP-04)
- OVR status (with/without) cannot be changed after creation — operator must create a new record
- Edit modal includes photo upload capability (operators can add forgotten photos after creation)

### View modal
- Same 2-column key-value layout as Phase 4 CCTV Requests view modal
- Inline photo thumbnails (120-150px) in a row below text fields
- Clicking thumbnail opens full-size lightbox/overlay
- With-OVR shows: Before Photo, After Photo, OVR Photo
- Without-OVR shows: Scene Photo (if any)
- Action buttons at bottom (Edit)

### Edit modal
- Modal dialog (shadcn Dialog) matching Phase 4 pattern
- 2-column grid layout on desktop, 1-column on mobile
- With-OVR fields: violation_type, vehicle_type, plate_number, enforcer_name, ovr_number, barangay, operator, location, notes + photo uploads (before, after, OVR)
- Without-OVR fields: violation_type, vehicle_type, plate_number, outcome, action_taken, barangay, operator, location, notes + scene photo upload

### Filters
- Shared filter bar across both tabs: Date From, Date To, Violation Type dropdown, Barangay dropdown
- Filters reset when switching tabs
- Violation type dropdown populated from distinct values in DB (or hardcoded list matching unified form)

### Export
- Per-tab export — exports only the current tab's filtered data
- Export respects current filter state (date range, type, barangay)
- Exported columns match table columns (WYSIWYG)
- File naming: `Violations_WithOVR_YYYY-MM-DD.xlsx` and `Violations_NoOVR_YYYY-MM-DD.xlsx`
- Uses Maatwebsite/Excel (already installed from Phase 4)

### Claude's Discretion
- Tab component styling (shadcn Tabs or custom)
- Photo lightbox implementation (simple overlay vs library)
- Filter bar violation type options (hardcoded list vs DB distinct query)
- Edit modal field ordering
- Loading/empty states for each tab
- Flash message text for edit/export actions
- Pagination default (25 rows per Phase 4 pattern)

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **Violation model** (`app/Models/Violation.php`): Fully defined with fillable, casts (ViolationOutcome enum), relationships (barangay, operator, creator), media collections (photo_before, photo_after, ovr_photo), activity logging
- **ViolationFactory** (`database/factories/ViolationFactory.php`): Ready for testing with violation types, vehicle types, outcomes
- **ViolationOutcome enum** (`app/Enums/ViolationOutcome.php`): Resolved, Unresolved, Pending
- **ViolationOvrFields.vue** (`resources/js/components/IncidentForm/TypeFields/`): 21 violation types, 12 vehicle types already defined — reuse these lists
- **ViolationNoOvrFields.vue** (`resources/js/components/IncidentForm/TypeFields/`): Same type lists + outcome options
- **DataTable + DataTablePagination + FilterBar + useTableFilters**: All shared components from Phase 3, proven in Phase 4
- **StatusBadge**: CVA variants including resolved/unresolved/pending colors
- **FormField, FormSelect, FormDateInput, FormTextarea**: Form wrappers with validation
- **ConfirmDialog**: Dialog with confirm/cancel
- **CctvRequestController + Index.vue**: Phase 4 reference implementation for the full index page pattern (controller, export, modals)
- **DocumentNumberService**: Generates doc numbers with -A suffix for violations

### Established Patterns
- **Controller pattern**: CctvRequestController with index (paginated + filtered), update, export methods
- **Inertia page props**: Paginated data + filter options (barangays, operators, types) passed as props
- **useTableFilters composable**: URL-synced filter state with debounced search
- **Export pattern**: Maatwebsite Excel export class, download triggered via GET with filter params
- **Wayfinder route functions**: TypeScript-safe route imports for controller actions
- **Gate::authorize()**: Authorization pattern (no $this->authorize())

### Integration Points
- **`routes/web.php` line 26**: Replace placeholder `Route::inertia('violations', 'modules/ComingSoon')` with controller routes
- **`HandleInertiaRequests.php`**: Update badge counts to use real Violation queries (with-OVR count, without-OVR count)
- **`resources/js/pages/modules/`**: New `violations/Index.vue` page
- **`AppSidebar.vue`**: Update sidebar to show sub-items under Traffic Violations with per-variant counts
- **Highlight-pulse**: Already set up in DataTable with `row-{id}` IDs — unified form redirect will highlight new violations

</code_context>

<specifics>
## Specific Ideas

- 21 violation types from existing ViolationOvrFields.vue: Back Ride No Helmet, Substandard Helmet, No Helmet, No Helmet and No License, DTS, Illegal Parking, Double Parking, One Way Violation, Counterflow, Obstruction, No Sticker, Expired Sticker, No License, Illegal Truck Ban, Illegal Passenger Boarding, No Entry, Trespassing, Reckless Driving, Unattended Vehicle, Illegal Vendor, Other
- 12 vehicle types from existing fields: Single Motor, Private Vehicle (Car), Private Vehicle (SUV/Van), Tricycle, E-Trike, Pedicab, L300/Multicab, Truck, PUV/Bus, Bicycle, E-Bike, Other
- Outcome display uses Filipino labels: "Napaalis / Resolved", "Hindi napaalis / Unresolved", "Pending follow-up"
- Follow Phase 4 CCTV Requests Index.vue as the structural template — same patterns for sorting, pagination, modals, export

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 06-traffic-violations*
*Context gathered: 2026-03-08*
