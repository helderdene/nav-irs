# Phase 11: Admin & Management - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Admin can manage users, operators, and barangays via CRUD interfaces, view a filterable audit log with expandable detail, and the system enforces record ownership (operators edit only their own records, enforcers are view-only, only admin can delete with soft delete).

</domain>

<decisions>
## Implementation Decisions

### User deactivation behavior
- Block deactivated users on next request via middleware check on `is_active` (redirect to login with "Account deactivated" message)
- Deactivated users appear in admin management table but are hidden from operator/user dropdowns throughout the app
- Simple toggle to reactivate — admin clicks "Activate" and user can log in again immediately
- Admin cannot deactivate themselves (prevent self-lockout)

### Audit log viewer
- Expandable rows: table shows user, action, model type, timestamp; click to expand and see before/after field changes from activitylog properties
- Filters: user, action type (created/updated/deleted), and date range — matches ADMN-05 requirements
- Shows entries from all models (CCTV requests, violations, waste disposals, etc.) — full system audit trail
- Each log entry links to the affected record's module page (e.g., CctvRequest entry links to CCTV Requests index)

### Ownership enforcement
- "Own records" defined by `operator_id` FK — the assigned operator owns the record
- Operators see all records in index tables (situational awareness for control center) but can only edit records assigned to their operator_id
- Admin can edit any record regardless of ownership
- Enforcers are view-only — can create incidents via unified form and view index pages, no edit/delete
- Only admin can delete records; deletion requires confirmation dialog
- Soft delete on all models — records marked deleted but retained in DB (government data retention)

### Admin page layout
- 4 separate full pages: /admin/users, /admin/operators, /admin/barangays, /admin/audit-log (matches existing sidebar navigation pattern)
- Modal forms for create and edit (reuses existing ConfirmDialog/modal patterns)
- Admin sets password on user creation (types password, hands credentials to user in office)
- Edit user modal includes optional "New Password" field (leave blank to keep current) for admin password resets

### Claude's Discretion
- Modal form field layout and validation UX
- Soft delete implementation approach (SoftDeletes trait vs custom)
- Audit log pagination size and expandable row animation
- How to map activity log_name to module routes for clickable links

</decisions>

<specifics>
## Specific Ideas

No specific requirements — open to standard approaches following existing app patterns.

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- `DataTable.vue`: TanStack table with sorting, loading skeletons, empty state — reuse for all 4 admin pages
- `FilterBar.vue`: Search + select + date filters with debounce — reuse for audit log and management tables
- `useTableFilters.ts`: Composable for filter state management with Inertia router — reuse directly
- `ConfirmDialog.vue`: Modal with confirm/cancel — extend for create/edit modals or create similar AdminFormDialog
- `StatusBadge.vue`: Color-coded pills with CVA variants — reuse for active/inactive status display

### Established Patterns
- Controllers: `Gate::authorize()`, `SORTABLE_COLUMNS` constant, `->paginate($perPage)->withQueryString()`, deferred Inertia props
- Models: `scopeFiltered()` with `->when()` chains for conditional filtering
- Policies: Role checks via `$user->hasRole('admin')`, return true/false
- Activity logging: `LogsActivity` trait with `getActivitylogOptions()` + `tapActivity()` for IP tracking

### Integration Points
- Placeholder routes at `routes/web.php:63-66` under `role:admin` middleware group — replace with resource controllers
- Sidebar navigation already has Admin section with links to users, operators, barangays, audit-log
- User model has `is_active` boolean, `operator_id` FK, and `HasRoles` trait
- Operator and Barangay models have `is_active` boolean and `LogsActivity` trait
- `Spatie\Activitylog\Models\Activity` table stores all audit data with old/new properties

</code_context>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>

---

*Phase: 11-admin-management*
*Context gathered: 2026-03-08*
