# Phase 15: Department Admin CRUD - Context

**Gathered:** 2026-03-16
**Status:** Ready for planning

<domain>
## Phase Boundary

Admin can manage the list of departments that tickets are assigned to. Departments are the assignment targets in the ticketing system (Phase 18). This phase delivers the CRUD interface only — no ticket creation or assignment workflow.

</domain>

<decisions>
## Implementation Decisions

### Department Fields
- **name** (required) — full department name (e.g., "Philippine National Police - Navotas")
- **abbreviation** (required) — short code, 3-10 chars (e.g., "PNP", "BFP", "CDRRMO")
- **phone** (optional) — contact phone number for the department
- **head_name** (optional) — name of the department head/contact person
- **description** (optional) — text description of responsibilities (e.g., "Handles fire emergencies and rescue operations")
- **is_active** (boolean, default true) — active departments appear in assignment dropdowns; inactive ones are hidden but preserved

### Sidebar Placement
- Add "Departments" under the existing Admin section, alongside Barangays, Operators, Users, and Audit Log
- No new sidebar group needed — reuse the existing Admin section

### Delete Behavior
- No delete functionality — deactivate only
- Toggle active/inactive via the edit form or an inline toggle
- Inactive departments are hidden from assignment dropdowns but preserved in DB for ticket history integrity

### Claude's Discretion
- Exact DataTable column layout and sort defaults
- Form field ordering in the Dialog modal
- Whether abbreviation is auto-uppercased or free-text
- Filter bar configuration (search + active/inactive filter)

</decisions>

<specifics>
## Specific Ideas

No specific requirements — follow the established Barangay CRUD pattern exactly (Dialog modals, DataTable, FilterBar, FormField components).

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- `BarangayController` (`app/Http/Controllers/Admin/BarangayController.php`): Exact pattern to follow — index with sorting/filtering, store, update. Skip destroy (deactivate only).
- `admin/barangays/Index.vue`: Full reference for Dialog-based CRUD with DataTable, FilterBar, FormField, ConfirmDialog, StatusBadge
- `DataTable` component: Server-side sorting/filtering/pagination with TanStack Table
- `FilterBar` component: Search input + select filters
- `FormField` component: Label + input + error display wrapper
- `StatusBadge` component: CVA-based status badges (active/inactive variants exist)
- `ConfirmDialog` component: Confirmation dialogs for destructive actions
- `useTableFilters` composable: Debounced search + filter state management
- Wayfinder route generation for all controller actions

### Established Patterns
- Admin controllers use SORTABLE_COLUMNS constant + query string filtering
- Admin pages use Dialog modals for create/edit (not separate pages)
- FormRequest classes for validation (Store + Update)
- `back()->with('success', ...)` for flash messages
- `paginate()->withQueryString()` for pagination

### Integration Points
- Sidebar nav config: Add "Departments" item to Admin section (same location as Barangays/Operators/Users)
- Route registration: Add to admin middleware group in `routes/web.php`
- TypeScript types: Add `AdminDepartment` to `@/types/admin`

</code_context>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 15-department-admin-crud*
*Context gathered: 2026-03-16*
