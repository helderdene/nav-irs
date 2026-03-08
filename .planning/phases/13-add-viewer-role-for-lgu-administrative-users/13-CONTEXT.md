# Phase 13: Add viewer role for LGU administrative users - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Add a read-only "viewer" role for LGU (Local Government Unit) administrative officials who need to monitor CCTV operations. Viewers can see all module data, dashboard, and reports but cannot create, edit, or delete any records. Role is created via Spatie laravel-permission and integrated into existing middleware, policies, sidebar, and user management.

</domain>

<decisions>
## Implementation Decisions

### Access scope
- Viewers have full read-only access to all 7 module index pages, dashboard, and reports
- Viewers can export data (Excel/PDF) from both module pages and the reports page
- Viewers can open detail/view modals to see full record info and photos — just no edit/delete actions
- Viewers cannot access the audit log page (admin-only)
- Viewers cannot access admin management pages (users, operators, barangays)

### Sidebar & navigation
- Viewers see the same sidebar as operators — all module links, dashboard, reports
- No Admin section visible to viewers
- Floating action button (FAB) and Ctrl+N shortcut hidden for viewers — they can't create incidents
- Role displayed as "LGU Viewer" in the NavUser component (not just "Viewer")

### User management
- Admin creates viewer accounts through existing Users admin page — just select "viewer" role
- No self-registration or approval flow — admin handles all account provisioning
- Viewers are NOT linked to an operator record (operator_id stays null) — they're LGU officials, not CCTV operators
- No limit on number of viewer accounts

### Data restrictions
- Viewers see all data across all 18 barangays — no scoping restrictions
- Full field visibility including enforcer names, operator assignments, and internal notes
- Viewer logins are logged in audit trail, but page views are not tracked (too noisy for read-only)

### Claude's Discretion
- Route middleware grouping strategy (new group or extend existing)
- Policy method implementation for viewer authorization
- How to handle the role name internally ("viewer") vs display label ("LGU Viewer")
- Test structure and coverage approach

</decisions>

<specifics>
## Specific Ideas

- Role name in Spatie is "viewer" but UI display label should read "LGU Viewer"
- Viewers are LGU administrative officials overseeing CCTV operations — they need the full picture without ability to modify

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- `RoleSeeder`: Already seeds admin/operator/enforcer — add viewer role here
- `AppSidebar.vue`: Uses `permissions` array on nav items and `userRoles` computed to filter — add viewer to allowed roles
- `NavUser.vue`: Displays role from `auth.roles` — map "viewer" to "LGU Viewer" display label
- Admin `Users/Index.vue`: Role dropdown from `props.roles` — viewer will appear automatically once seeded
- `HandleInertiaRequests`: Shares `auth.roles` — no changes needed, viewer role will flow through

### Established Patterns
- Route middleware: `role:admin|operator` for reports, `role:admin` for admin pages — extend to include viewer where needed
- Policies: `update`/`delete` return false for non-admin/non-owner — viewer gets false on all write operations
- Frontend role checks: `authRoles.includes('admin')` pattern used across module pages for edit/delete visibility
- FAB visibility: Already role-aware in IncidentForm component via `isEnforcer`/`isAdmin` computed

### Integration Points
- `routes/web.php`: Add viewer to route middleware groups (most module index routes currently open to all authenticated users)
- `RoleSeeder`: Add `Role::findOrCreate('viewer', 'web')`
- `AppSidebar.vue`: Update permission arrays to include 'viewer' for module sections
- `IncidentForm.vue`: Hide FAB for viewer role
- 6 module policies: Ensure viewer gets denied on create/update/delete
- `UserController` (admin): Viewer role appears in role dropdown

</code_context>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 13-add-viewer-role-for-lgu-administrative-users*
*Context gathered: 2026-03-08*
