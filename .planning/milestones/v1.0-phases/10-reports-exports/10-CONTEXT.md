# Phase 10: Reports & Exports - Context

**Gathered:** 2026-03-08
**Status:** Ready for planning

<domain>
## Phase Boundary

Dedicated Reports page with 7 report cards covering all modules. Each report offers Excel and/or PDF download with per-card date range and filter controls. Styled Excel reports with logo headers and totals. PDF generation via DomPDF for formal documents. Existing per-module inline exports are NOT modified.

</domain>

<decisions>
## Implementation Decisions

### Reports page layout
- Card grid layout: 3 cards per row on desktop, responsive down to 1 column on mobile
- 7 report cards total (added Electrical Incidents beyond the original 6 in the spec):
  1. CCTV Requests Summary (Excel + PDF)
  2. Violations Report (Excel + PDF)
  3. Apprehensions Report (Excel + PDF)
  4. Waste Disposal Log (Excel + PDF)
  5. Electrical Incidents Report (Excel + PDF)
  6. Monthly Accommodation Report (Excel + PDF)
  7. Annual Summary Report (Excel + PDF)
- Each card shows: report name, description, format icon (Excel/PDF), and a Generate dropdown button
- Filters embedded inside each card (date range picker, optional barangay/type filters per report)
- Monthly Accommodation card uses month/year selector; Annual Summary uses year selector
- Replaces the current ComingSoon placeholder at `/reports` route

### Excel report styling
- Enhanced styled format for Reports page exports (NOT the existing per-module inline exports)
- Title row with Navotas city logo image on the left, report title centered, date range on the right
- Styled column headers: bold text, colored background
- Alternating row shading for readability
- Auto-width columns
- Frozen header row
- Totals/summary row at bottom with record count and countable breakdowns (e.g., POSITIVE/NEGATIVE counts for CCTV, with-OVR/without-OVR for violations)
- Existing per-module inline exports stay as basic quick data dumps (two tiers: quick vs formal)

### PDF generation
- Use DomPDF (barryvdh/laravel-dompdf) instead of PhpWord for document generation
- All 7 reports offer both Excel and PDF format options
- Generate button has dropdown: default click = Excel, dropdown reveals PDF option
- PDF templates rendered from Blade views with CSS styling
- Professional government-style layout: city logo header, report title, formatted tables, footer
- Monthly Accommodation Report: build a reasonable default template now (city logo, title, month/year, summary table per module, record counts, generated-by footer). Can be refined later when Division Head provides actual format.
- Annual Summary Report: full-year summary across all modules in PDF format
- Synchronous generation and immediate download (no queuing)

### Access control
- Admin and Operator roles can access Reports page and generate any report
- Enforcers cannot access the Reports page
- All report generations logged in audit trail (who, which report, filters used, timestamp)
- No rate limiting on report generation (government office data volume, not high-traffic)
- Sidebar 'Reports' link: plain link with no badge count

### Claude's Discretion
- Exact card styling and spacing within the grid
- DomPDF Blade template structure and CSS details
- How to organize the ReportController (single controller with type param vs separate methods)
- City logo file placement and management (storage path)
- Exact filter combinations per report card (which cards get barangay filter vs just date range)

</decisions>

<specifics>
## Specific Ideas

- User changed spec from Word (PhpWord) to PDF (DomPDF) for formal documents -- update REQUIREMENTS.md out-of-scope note about PDF
- Each card should have a format icon distinguishing Excel vs PDF availability
- Generate dropdown button pattern: primary action = Excel, secondary = PDF
- City logo must be embedded in both Excel headers and PDF documents

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- 7 existing Export classes in `app/Exports/` (CctvRequestExport, ViolationWithOvrExport, ViolationNoOvrExport, ApprehensionExport, AccidentExport, WasteDisposalExport, ElectricalIncidentExport): Use as reference for data queries and column mappings, but Reports page creates new styled versions
- Maatwebsite/Excel already installed: WithStyles, WithColumnWidths, AfterSheet concerns available for enhanced formatting
- FilterBar component (`resources/js/components/`): Date range picker and dropdown filters can be adapted for per-card filter controls
- DashboardService pattern (`app/Services/DashboardService.php`): Encapsulates aggregation queries; same pattern for ReportService

### Established Patterns
- Export classes use FromQuery + WithHeadings + WithMapping pattern (Maatwebsite/Excel)
- scopeFiltered() model scopes on all models for consistent filter application
- Wayfinder route generation for frontend-to-backend communication
- Gate::authorize() for authorization checks (not $this->authorize())

### Integration Points
- Replace existing `Route::inertia('reports', ...)` ComingSoon placeholder with ReportController
- Sidebar navigation already has Reports link (plain, no badge -- matches decision)
- spatie/laravel-activitylog for audit logging of report generation
- City logo file needs to be added to storage or public assets

</code_context>

<deferred>
## Deferred Ideas

None -- discussion stayed within phase scope

</deferred>

---

*Phase: 10-reports-exports*
*Context gathered: 2026-03-08*
