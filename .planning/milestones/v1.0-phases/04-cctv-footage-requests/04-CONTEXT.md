# Phase 4: CCTV Footage Requests - Context

**Gathered:** 2026-03-07
**Status:** Ready for planning

<domain>
## Phase Boundary

First full module — operators create, track, filter, and export CCTV footage requests with approval workflow. This validates all Phase 3 shared components (DataTable, FilterBar, FormField, StatusBadge, ConfirmDialog) end-to-end. Covers RQST-01 through RQST-11. No other modules are delivered.

</domain>

<decisions>
## Implementation Decisions

### Approval workflow
- Request starts as `open` on creation
- Operator explicitly clicks a "Submit for Approval" button to transition from `open` to `for_approval` — no auto-transition on result change
- NEGATIVE result does NOT auto-close — operator must manually close the request (stays open until explicitly closed)
- Admin approves via inline action button on the table row — a small dialog pops asking for CSP number, then approves (transitions to `approved`)
- Approve button (check icon) appears only for admin on `for_approval` status rows
- Once approved or closed, the request becomes read-only — only admin can reopen/edit if needed
- Operators can edit requests in `open` or `for_approval` status

### Create/Edit form
- Modal dialog (shadcn Dialog) for both create and edit — consistent with Phase 3 decision
- Doc number auto-generated server-side on save — not shown in the create form, user sees it in the table after saving
- Required fields: request_date, case_type, barangay, requesting_party
- Optional fields: location, operator, result, remarks
- Request date defaults to today, operator can change for past requests
- Result (POSITIVE/NEGATIVE/PENDING) settable at creation, defaults to PENDING
- Operator field auto-fills with the logged-in user's linked operator (if they are one), changeable via dropdown to any active operator
- Case type: dropdown with 19 predefined options (18 types + "Other"). When "Other" is selected, a conditional text input appears below for custom case type. Hidden otherwise.
- 2-column grid layout on desktop, stacking to 1 column on mobile

### Table columns & actions
- Columns: Doc #, Date, Case Type, Requesting Party, Location, Operator, Result (StatusBadge), Status (StatusBadge), CSP #, Actions
- Actions column: View (eye icon), Edit (pencil icon), Approve (check icon — admin only, visible only on `for_approval` rows)
- No delete action — records are never deleted from this module
- Eye icon opens a card-style detail modal with labeled key-value pairs, status badge prominent at top, action buttons at bottom
- Clicking a table row does NOT open the detail — only the eye icon does
- Edit icon hidden on approved/closed requests (read-only after approval)

### Excel export
- Export button in top bar action slot (next to "+ New Request" button)
- Exports exactly what's on screen — same columns as the table, filtered by current filter state
- File named `CCTV_Requests_YYYY-MM-DD.xlsx`
- Uses Maatwebsite/Excel (laravel-excel) package for export

### Claude's Discretion
- Form field ordering within the 2-column grid
- Detail modal card layout and styling
- Approve dialog design (CSP number input + confirm)
- "Submit for Approval" button placement (inside edit modal or as table row action)
- Loading/empty states for the table
- Flash message text for create/edit/approve/close actions
- Filter bar configuration (which filters to show, dropdown options populated from DB)
- Pagination default (25 rows)

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- **CctvRequest model** (`app/Models/CctvRequest.php`): Fully defined with fillable, casts, relationships (barangay, operator, approvedByUser, creator), activity logging
- **CctvRequestFactory** (`database/factories/CctvRequestFactory.php`): Ready for testing with realistic fake data
- **CctvRequestStatus enum** (`app/Enums/CctvRequestStatus.php`): Open, ForApproval, Approved, Closed
- **CctvRequestResult enum** (`app/Enums/CctvRequestResult.php`): Positive, Negative, Pending
- **DocumentNumberService** (`app/Services/DocumentNumberService.php`): `generate('cctv_request', $date)` — DB-locked atomic counter
- **DataTable + DataTablePagination** (`resources/js/components/`): TanStack Table with manual sorting/pagination/filtering
- **FilterBar + useTableFilters** (`resources/js/components/`, `resources/js/composables/`): Filter bar with URL sync, debounced search
- **FormField, FormSelect, FormDateInput, FormTimeInput, FormTextarea**: Form wrappers with validation
- **StatusBadge**: CVA variants for all statuses including open, for_approval, approved, closed, positive, negative, pending
- **ConfirmDialog**: Dialog with confirm/cancel, destructive variant, loading state
- **AppSidebarHeader action slot**: Top bar supports injecting action buttons per page

### Established Patterns
- **Inertia useForm**: For form submission with server-side validation
- **FormRequest classes**: Server-side validation via dedicated request classes
- **Spatie activity logging**: Already on CctvRequest model via LogsActivity trait
- **Route naming**: `cctv-requests.index` exists as placeholder — replace with controller
- **RBAC middleware**: `role:admin` middleware group for admin-only routes

### Integration Points
- **`routes/web.php` line 14**: Replace placeholder `Route::inertia('cctv-requests', ...)` with resource controller routes
- **`HandleInertiaRequests.php`**: Already shares badge counts — will use real query counts
- **`resources/js/pages/modules/`**: New Vue pages for index (table), create/edit modals rendered from index
- **`app/Http/Controllers/`**: New CctvRequestController with index, store, update, approve, close, export actions
- **`package.json`**: Maatwebsite/Excel needs composer install (not npm)

</code_context>

<specifics>
## Specific Ideas

- 19 predefined case types from dev spec: Theft, Robbery / Hold-up, Physical Injury, Vehicular Accident, Hit and Run, Missing / Lost Item, Missing Person, Missing Animal, Damage to Property, Malicious Mischief, Estafa, Carnapping, Scandal, Stabbing Incident, Road Rage, Criminal Case, Illegal Parking / Obstruction, Traffic Violation, Other
- Prototype table at `docs/cctv_prototype_4.html` shows the exact table layout and sample data to match
- CSP number format from prototype: `CSP-####` (e.g., CSP-0041, CSP-0287, CSP-0412)

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 04-cctv-footage-requests*
*Context gathered: 2026-03-07*
