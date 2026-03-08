# Phase 9: Analytics Dashboard - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Aggregated analytics dashboard across all 7 modules with summary cards, interactive charts, sortable tables, and activity feed. Filters by year, month, and barangay update all widgets. Follow the prototype layout closely, filling in gaps from requirements with the same visual patterns.

</domain>

<decisions>
## Implementation Decisions

### Charting approach
- Use Chart.js + vue-chartjs (install `chart.js` and `vue-chartjs` packages)
- Apply prototype's color palette (navy, blue, green, red, orange) to Chart.js charts
- Let Chart.js handle layout/spacing/fonts its own way — don't over-customize to match prototype pixel-for-pixel
- Monthly CCTV Requests chart (DASH-02): vertical bars (months on x-axis, count on y-axis)
- Result breakdown doughnut (DASH-03): three slices — POSITIVE (blue), NEGATIVE (red), PENDING (yellow/orange) with legend counts
- Top 10 case types (DASH-04): horizontal bar chart
- Violations by type (DASH-05): bar chart (orientation at Claude's discretion)

### Summary cards
- 7 cards total — one per module: CCTV Requests, Violations, Apprehensions, Accidents, Waste Disposals, Electrical Incidents, and one combined/total
- No separate "Positive Result Rate" card — the doughnut chart covers that breakdown
- Each card shows year-to-date count for the selected year (default: current year)
- Each card includes a trend indicator comparing to previous month (e.g., "+12 vs last month" or "↓ 3 vs last month")
- Layout: 2 rows on desktop (4 + 3 or responsive grid wrapping)
- Card styling follows prototype pattern: colored icon, large number, label, trend line

### Filter placement & behavior
- Filter bar sits below the page header (greeting + date), above the summary cards
- Three dropdowns: Year, Month (optional, defaults to "All Months"), Barangay (defaults to "All")
- Instant Inertia reload on any filter change (router.get with new query params, no Apply button)
- Filters affect ALL widgets: summary cards, charts, tables, and activity feed
- Default state: current year, all months, all barangays
- Filter state persisted in URL query params (bookmarkable, shareable)

### Widget layout
- Row 1: Summary cards (7 cards in responsive grid)
- Row 2: 70/30 grid — Monthly CCTV Requests bar chart (left, 70%) + Result doughnut + Top 10 Case Types (right, 30%)
- Row 3: 50/50 grid — Violations by Type chart (left) + Operator Performance table (right)
- Row 4: 50/50 grid — Incidents by Barangay table (left) + Recent Activity feed (right)

### Barangay table (DASH-06)
- Sortable table with columns: Barangay, Requests, Violations, plus per-case-type count columns
- Shows all 18 barangays with their incident counts broken down by case type
- Volume/mini-bar indicator column like prototype

### Operator performance table (DASH-07)
- Columns: Operator Name, Requests Handled, Total Incidents Logged, Last Active
- Sortable by any column
- Shows operators who have activity in the filtered period

### Activity feed (DASH-08)
- Last 20 records across all modules
- Each item: colored dot (module color), operator name (bold), action description, relative timestamp
- Clickable rows — clicking navigates to the module's index page
- Color coding per module type (green for requests, orange for waste, blue for approvals, red for accidents, etc.)

### Page header
- Personalized greeting: time-based ("Good morning/afternoon/evening") + user's first name
- Subtitle: today's date formatted (e.g., "March 8, 2026")
- Matches prototype pattern

### Claude's Discretion
- DashboardController query optimization strategy (single controller method vs service class)
- Chart.js configuration details (animations, tooltips format, legend positioning)
- Violations by type chart orientation (horizontal vs vertical)
- Summary card icon choices (Lucide icons)
- Activity feed item text format and module-to-color mapping
- Loading states / skeleton design while data loads
- Mobile responsive layout (stacking behavior)

</decisions>

<specifics>
## Specific Ideas

- Follow prototype layout closely — 70/30 grid for charts row, 50/50 for tables row
- Prototype greeting: "Good morning, Maria" with "Here's what's happening across all monitoring units today — March 7, 2026"
- Prototype donut shows percentage in center with "POSITIVE" label below, legend to the right
- Prototype barangay table has mini-bar indicators for volume comparison
- Activity feed items use colored dots matching module types with relative timestamps ("2m ago", "1h ago")
- Case type counts should appear as columns in the barangay breakdown table (user-requested addition beyond prototype)

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- `Dashboard.vue`: Exists as placeholder page with AppLayout wrapper — will be replaced with full dashboard
- `FilterBar.vue`: Existing filter bar component from Phase 3 — can be adapted for year/month/barangay dropdowns
- `StatusBadge.vue`: CVA-based badge component with module-specific color variants
- `DataTable` + TanStack Table: Existing sortable table pattern for barangay and operator tables
- `AppLayout.vue`: Standard page layout with sidebar, breadcrumbs — dashboard wraps in this
- 6 Eloquent models with `scopeFiltered` methods: CctvRequest, Violation, Accident, Apprehension, WasteDisposal, ElectricalIncident
- `Barangay` and `Operator` models for reference data
- `HandleInertiaRequests.php`: Already shares `moduleCounts` for sidebar badges — similar aggregation needed for dashboard

### Established Patterns
- Server-side data via Inertia props (controller computes, passes to Vue page)
- Filter state in URL query params (existing pattern in all module index pages)
- Instant filter reload via Inertia router.get (FilterBar pattern)
- Wayfinder route generation for navigation

### Integration Points
- Dashboard route already exists at `/dashboard` (currently renders placeholder)
- Sidebar "Dashboard" nav item already wired with active state
- Will need new DashboardController to replace the current Route::inertia placeholder
- Activity feed clickable rows need Wayfinder route functions for each module index

</code_context>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 09-analytics-dashboard*
*Context gathered: 2026-03-08*
