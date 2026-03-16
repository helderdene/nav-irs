# Phase 18: Ticket Management UI - Context

**Gathered:** 2026-03-16
**Status:** Ready for planning

<domain>
## Phase Boundary

Operators can manage the full ticket lifecycle — view queue, assign to departments, track status, resolve with notes, export filtered lists to Excel, and see ticket metrics on the dashboard. Enforcers (responders) see only tickets assigned to their department and can update status / resolve. Department performance metrics visible to admin. Public tracking portal (Phase 19) and SMS notifications (Phase 20) are separate phases.

</domain>

<decisions>
## Implementation Decisions

### Sidebar Navigation
- "Tickets" as a top-level sidebar nav item alongside Dashboard, Modules, Reports
- Not nested under Modules or a new group — reflects v2.0 core feature importance
- All authenticated roles see the nav item (visibility scope is controlled at the data level)

### Ticket List Page
- Full DataTable page at /tickets with server-side sorting, filtering, and pagination
- FilterBar with: search (tracking #), status dropdown, department dropdown, date range, incident type dropdown
- Compact default columns: Tracking #, Status (badge), Incident Type, Department, Reporter Name, Date Created
- Reporter phone hidden from Enforcer and Viewer roles in all views (SC #8)
- Export button in FilterBar — exports current filtered results to .xlsx via PhpSpreadsheet
- Mobile card view for enforcers using DataTable #card slot pattern — shows tracking #, status badge, incident type, department

### Ticket Detail Page
- Full separate page at /tickets/{id} — clicking a row in the list navigates here
- Shows all ticket information: tracking number, status, incident type + link to incident record, department, reporter info (role-gated phone), source type, timestamps
- Vertical timeline with dots for status change history — left-aligned line with dots, user name, timestamp, and notes per entry
- Chronological order (oldest first, newest at bottom)

### Assignment Workflow
- Department dropdown (active departments only) with an "Assign" button on the detail page
- Auto-transitions Open → Assigned per Phase 16 decision (single action for operators)
- Only operators and admins can assign departments

### Status Lifecycle Controls
- Full lifecycle controls available to operators and admins — can do any valid transition: Assign, In Progress, Resolve (with notes modal), Close
- Enforcers can mark In Progress and Resolve (with required resolution notes) — cannot assign departments or close tickets
- Viewers have no action buttons — read-only access
- Status action buttons shown contextually based on current status and user role

### Responder (Enforcer) Experience
- Enforcers are mapped to departments via a new `department_id` FK on users table
- Admin assigns an enforcer to a department via user management (one enforcer → one department)
- Enforcers see ONLY tickets assigned to their department — filtered at query level
- Same /tickets route and page for all roles — role-filtered data and UI
- Ticket is assigned to the department as a whole — any enforcer in that department can pick it up (no per-enforcer assignment)

### Dashboard Ticket Widget
- New row of ticket summary cards placed above existing module charts (after SummaryCards row)
- 4 cards: Open count, Assigned count, In Progress count, Avg Resolution Time (assigned_at → resolved_at)
- Respects existing dashboard filters (year, month, barangay) — barangay filter works via incident's barangay_id through the morph relation
- Card styling consistent with existing SummaryCards component pattern

### Department Performance Metrics (ASGN-05)
- Dashboard section (new row/table) showing: department name, tickets assigned count, tickets resolved count, average resolution time
- Visible to admin and operator roles
- Respects same dashboard filters as other widgets

### Claude's Discretion
- Exact DataTable column widths and sort defaults
- Detail page layout structure (sections, grid arrangement)
- Timeline component internal styling
- Export column ordering and formatting
- Status action button placement and styling on detail page
- How department_id migration interacts with existing user management UI (minimal change — add a department select to user edit form)
- Department performance table/chart component design

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Ticket backend (Phase 16 output)
- `app/Services/TicketService.php` — create(), transition(), assignDepartment() methods — all lifecycle operations
- `app/Models/Ticket.php` — Polymorphic model with fillable fields, relationships, casts
- `app/Models/TicketStatusHistory.php` — Status change audit records
- `app/Enums/TicketStatus.php` — Open/Assigned/InProgress/Resolved/Closed with transition rules
- `app/Enums/TicketSourceType.php` — cctv/public/responder/barangay source types

### Existing page patterns
- `resources/js/pages/modules/cctv-requests/Index.vue` — Full DataTable page with FilterBar, Dialog modals, role-based actions, mobile card view, export button
- `resources/js/pages/admin/barangays/Index.vue` — Admin CRUD with Dialog modals, DataTable, FilterBar, StatusBadge
- `resources/js/pages/admin/departments/Index.vue` — Department CRUD page (Phase 15 output)

### Dashboard
- `resources/js/pages/Dashboard.vue` — Dashboard page with component composition
- `resources/js/components/dashboard/SummaryCards.vue` — Card component pattern for metrics
- `app/Http/Controllers/DashboardController.php` — Dashboard data flow with DashboardService
- `app/Services/DashboardService.php` — Filter application, metric calculation patterns

### Reusable components
- `resources/js/components/DataTable.vue` — Server-side sorting/filtering/pagination with TanStack Table and #card slot
- `resources/js/components/FilterBar.vue` — Search + select filters
- `resources/js/components/StatusBadge.vue` — CVA-based status badges
- `resources/js/components/FormField.vue` — Label + input + error wrapper
- `resources/js/components/FormSelect.vue` — Select dropdown component

### Export pattern
- `app/Http/Controllers/ReportController.php` — PhpSpreadsheet export pattern

### Architecture
- `.planning/codebase/CONVENTIONS.md` — Code conventions, naming patterns, Vue component patterns
- `.planning/codebase/ARCHITECTURE.md` — System architecture, data flow

### Requirements
- `.planning/REQUIREMENTS.md` — ASGN-02 (assign), ASGN-03 (in progress), ASGN-04 (resolve), ASGN-05 (dept performance), TKUI-01 (list), TKUI-02 (detail), TKUI-03 (export), TKUI-04 (dashboard widget)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `DataTable` component: Server-side sorting/filtering/pagination with TanStack Table and #card slot for mobile — direct reuse for ticket list
- `FilterBar` component: Search input + select filters — extend with status/department/incident-type dropdowns
- `StatusBadge` component: CVA-based badges — add ticket status variants (open/assigned/in_progress/resolved/closed)
- `SummaryCards` component: Dashboard metric cards with trend — pattern for ticket summary widget
- `useTableFilters` composable: Debounced search + filter state management — reuse for ticket list
- `PhpSpreadsheet` export: Existing pattern in ReportController — follow for ticket export
- Wayfinder route generation: Auto-generates TypeScript route functions for all controllers

### Established Patterns
- Admin controllers use SORTABLE_COLUMNS constant + query string filtering
- Module pages use DataTable with FilterBar, role-based action buttons, and mobile card view
- DashboardService aggregates metrics with year/month/barangay filters
- FormRequest classes for all validation (Store + Update patterns)
- `back()->with('success', ...)` for flash messages
- `paginate()->withQueryString()` for pagination

### Integration Points
- Sidebar nav config: Add "Tickets" as top-level item
- Route registration: Add ticket routes to auth middleware group in `routes/web.php`
- Dashboard: Add ticket metrics to DashboardController + DashboardService
- Users table: Add `department_id` FK for enforcer-department mapping
- User management: Add department select to user edit form (admin only, enforcer role)
- TypeScript types: Add Ticket, TicketDetail, TicketSummary types

</code_context>

<specifics>
## Specific Ideas

- Enforcer department mapping is a new data model change (department_id on users) that also requires a migration and user management UI update
- The "assigned to department → all enforcers in that department see it" pattern means query scoping: `Ticket::where('department_id', $user->department_id)` for enforcers
- Vertical timeline component is new — no existing timeline pattern in the codebase

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 18-ticket-management-ui*
*Context gathered: 2026-03-16*
