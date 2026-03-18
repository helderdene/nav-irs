# Phase 26: Service Layer Adaptation - Context

**Gathered:** 2026-03-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Dashboard analytics, report exports, and ticketing all work correctly with the unified Incident model and dynamic types. Old hardcoded service layers (DashboardService, ReportService, 7 export classes) are replaced with dynamic equivalents that query the unified incidents table and derive labels/columns from IncidentType. Old module-specific code is deleted — not kept alongside.

</domain>

<decisions>
## Implementation Decisions

### Dashboard Summary Cards
- One summary card per active incident type, dynamically rendered from database
- Each card shows: type name (from IncidentType.name), Lucide icon (from IncidentType.icon), category color accent, incident count, and trend (vs prior period)
- Scales automatically as admin adds new types

### Dashboard Charts
- Replace all 4 module-specific charts with generic equivalents:
  1. Monthly Incidents trend line (all types stacked or selectable by type)
  2. Incidents by Type bar chart (replaces both Violations by Type and Top Case Types)
  3. Remove CCTV-specific Result Breakdown and Monthly CCTV Requests charts
- Chart labels and colors derived from IncidentType and IncidentCategory data

### Dashboard Tables
- Barangay Breakdown: total incident count + breakdown for top 3 types per barangay
- Operator Performance: total incidents per operator across all types (expanded from CCTV + violations only)

### Dashboard Filters
- Add incident type and category filter dropdowns to existing date range + barangay filters
- All charts, tables, and summary cards update to reflect filter selection
- Category dropdown filters types shown; type multi-select for granular filtering

### Activity Feed
- Query unified 'incident' log_name only (from Spatie Activity Log on Incident model)
- Entries show incident type name dynamically (e.g., "Created Violation w/ OVR #030826-0001")
- Old activity from legacy models (log_name='cctv_request', 'violation', etc.) excluded until Phase 27 migration

### Enforcer Dashboard
- Adapt to query unified Incident model filtered by types where enforcer role is in allowed_roles
- Summary cards and activity feed show only enforcer-allowed types
- Scales automatically as admin assigns new types to enforcers

### Unresolved Tickets Widget
- Keep current layout as-is — already queries Ticket model directly
- Only update incident type label display to use dynamic IncidentType.name instead of hardcoded dictionary

### Report Page Presentation
- One report card per active incident type, dynamically rendered (using type icon, name, category color)
- Each card offers Excel and PDF download with date range filter
- Monthly Accommodation and Annual Summary remain as cross-type aggregate reports with dynamic rows per active type

### Report Export Columns
- Shared columns (doc#, date, time, location, barangay, operator, notes) + ALL non-photo custom fields from field_schema in sort_order
- Column headers from field_schema label
- Consistent across all types

### Report Export Styling
- Reuse HasReportStyling trait and styled header/footer pattern from existing report exports
- Column headers and widths generated dynamically from field_schema
- Same professional government-branded look for any type

### Aggregate Reports
- Monthly Accommodation: one row per month with columns for each active incident type (counts), dynamically generated
- Annual Summary: same pattern for the year
- Type names and counts come from database, scales automatically

### Report Routes
- Single parameterized route: `GET /reports/{incidentType:slug}/export?format=excel|pdf&date_from=&date_to=`
- Controller resolves type from slug, builds dynamic export
- Old 7 module-specific route handlers removed

### Data Source
- Dashboard and reports query ONLY the unified incidents table
- Old data in legacy tables invisible until Phase 27 migration
- Acceptable since system is pre-launch — no real historical data at stake

### Old Code Removal
- Replace DashboardService entirely — rewrite to query unified Incident model
- Replace ReportService entirely — rewrite with dynamic module queries
- Delete all 7 module-specific export classes and their report-styled variants
- Delete old ReportController route handlers
- Clean break, not dual-code coexistence

### Ticket Creation on Listings
- "Create Ticket" button in view modal footer (next to Edit/Delete) when incident has no ticket
- Opens existing ticket creation flow
- Not in row action menu — keeps action deliberate

### Ticket Status on Listings
- Listing table/card shows a small ticket status badge next to doc number when incident has a ticket
- View modal has Ticket section at bottom: tracking number, status badge, department, "View Ticket" link

### Ticket Status Sync
- No incident custom_field sync on ticket resolution — ticket status IS the resolution status
- Remove hardcoded syncIncidentStatus() logic for CctvRequest/Violation
- Simplifies logic, avoids guessing which custom field means "status"

### Ticket Type References
- Replace all hardcoded INCIDENT_TYPE_LABELS dictionaries with dynamic IncidentType::query()
- Ticket creation page lists all active incident types from database
- Ticket listing filter shows dynamic type names

### Claude's Discretion
- DashboardService refactoring architecture (single service vs split by concern)
- Chart.js configuration for new generic charts
- Excel column width calculation strategy for dynamic fields
- PDF Blade template adaptation approach
- Exact filter UI component layout
- Test strategy and coverage scope
- Enforcer dashboard Vue component refactoring approach
- HasReportStyling trait adaptation for variable column counts

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Dashboard (Being Replaced)
- `app/Services/DashboardService.php` — 593 lines, queries 6 old models, hardcoded MODULES/LABELS constants, all methods need rewrite
- `app/Http/Controllers/DashboardController.php` — Admin dashboard (lines 114-166) and enforcer dashboard (lines 27-112), data passed to Vue
- `resources/js/pages/Dashboard.vue` — Admin dashboard page receiving props from controller
- `resources/js/pages/EnforcerDashboard.vue` — Enforcer dashboard with hardcoded violation + apprehension queries
- `resources/js/components/dashboard/SummaryCards.vue` — Hardcoded 6-module icons/colors
- `resources/js/components/dashboard/ResultBreakdownChart.vue` — CCTV-only result chart (being removed)
- `resources/js/components/dashboard/DashboardFilters.vue` — Current date + barangay filters (needs type/category additions)
- `resources/js/components/dashboard/UnresolvedTickets.vue` — Ticket widget (keep, update labels only)

### Reports (Being Replaced)
- `app/Services/ReportService.php` — Hardcoded MODULES/MODULE_LABELS constants, monthly/annual count methods
- `app/Http/Controllers/ReportController.php` — 7 separate route handlers + PDF generation
- `app/Exports/` — 7 module-specific export classes (ViolationWithOvrExport, CctvRequestExport, etc.)
- `app/Exports/Reports/` — Styled report variants with HasReportStyling trait
- `app/Exports/Reports/Concerns/HasReportStyling.php` — Styling trait to reuse
- `resources/js/pages/modules/reports/Index.vue` — Report card grid page
- `resources/js/components/ReportCard.vue` — Individual report card component

### Ticketing (Being Adapted)
- `app/Services/TicketService.php` — syncIncidentStatus() at lines 103-132 (hardcoded, being simplified)
- `app/Http/Controllers/TicketController.php` — getIncidentTypeOptions() at lines 250-256 (hardcoded dictionary)
- `app/Exports/TicketExport.php` — INCIDENT_TYPE_LABELS dictionary at lines 13-20
- `app/Models/Ticket.php` — Polymorphic ticketable morph, TicketStatus/TicketSourceType enums

### Dynamic System (Phase 21-25 Foundation)
- `app/Models/Incident.php` — Unified model, custom_fields JSON, tickets() morph, filtered() scope, activity logging
- `app/Models/IncidentType.php` — field_schema, allowed_roles, is_active, slug, icon, category relationship
- `app/Models/IncidentCategory.php` — icon, color, sort_order, withActiveTypes scope
- `app/Models/Barangay.php` — Needs incidents() HasMany relation added
- `app/Models/Operator.php` — Needs incidents() HasMany relation added

### Prior Phase Contexts
- `.planning/phases/21-schema-foundation/21-CONTEXT.md` — Unified Incident model, field_schema format, DocumentNumberService
- `.planning/phases/25-dynamic-listing-navigation/25-CONTEXT.md` — Dynamic listing, sidebar, view modal, static Tailwind color maps

### Requirements
- `.planning/REQUIREMENTS.md` — SVC-01 (dashboard), SVC-02 (reports), SVC-03 (ticketing)

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `HasReportStyling` trait — Header formatting, borders, government branding for Excel exports — reuse with dynamic column adaptation
- `DocumentNumberService::generateForType()` — Already dynamic, no changes needed
- `Incident::filtered()` scope — Date range, barangay, operator, search filters already implemented
- `DynamicIcon.vue` — Renders Lucide icon by name from database — use in summary cards and report cards
- Static Tailwind colorClasses maps (Phase 22 pattern) — Reuse for summary card and report card category color accents
- `DataTable.vue` with #card slot — Already dynamic from Phase 25, listing changes are additive (ticket badge)
- `Chart.js` — Already installed, bar/line/doughnut chart components exist in dashboard/

### Established Patterns
- Shared Inertia props via `HandleInertiaRequests` — sidebarCategories and incidentCounts already shared (Phase 25)
- `SORTABLE_COLUMNS` constant on controllers for validated sort params
- `useTableFilters` composable for filter state management with debounced navigation
- `Incident->tickets()` MorphMany relationship already wired (Phase 21)
- Spatie Activity Log with log_name='incident' on unified Incident model

### Integration Points
- `HandleInertiaRequests` — Add dashboard-specific shared data (type counts for summary cards, category data for filters)
- `routes/web.php` — New parameterized report export route, remove old 7 report routes
- `Barangay` model — Add `incidents(): HasMany` relationship for breakdown table
- `Operator` model — Add `incidents(): HasMany` relationship for performance table
- View modal (Phase 25) — Add "Create Ticket" button and ticket status section
- Listing table/card (Phase 25) — Add ticket status badge column/indicator

</code_context>

<specifics>
## Specific Ideas

- Dashboard charts become generic: monthly trend (all types stacked) + incidents by type bar chart — no more CCTV-only or violation-only specialized charts
- Report cards mirror the type selector pattern: one card per type with icon, name, and category color
- Ticket status badge on listing rows gives operators quick at-a-glance visibility without opening the modal
- syncIncidentStatus() is simplified to a no-op for custom fields — ticket status is the canonical resolution status

</specifics>

<deferred>
## Deferred Ideas

- Data migration from 7 legacy tables to unified incidents table — Phase 27 (MIG-01, MIG-02, MIG-03)
- Old model/controller/component cleanup — Phase 27
- Old activity log migration (legacy log_name values to 'incident') — Phase 27
- Per-type custom report templates — Future Requirement RPT-01
- Cross-type comparative reports — Future Requirement RPT-02
- Configurable status field sync on ticket resolution — future enhancement if governance requires it
- "All Incidents" combined view across types — future enhancement
- Export column selection by user — future enhancement

</deferred>

---

*Phase: 26-service-layer-adaptation*
*Context gathered: 2026-03-18*
