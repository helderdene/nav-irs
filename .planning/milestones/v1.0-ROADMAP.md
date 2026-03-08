# Roadmap: CCTV-MES

## Overview

The CCTV Monitoring & Enforcement System replaces Navotas City's Excel-based CCTV tracking across 7 incident categories. The roadmap builds from foundation (auth, RBAC, data layer) through app shell and shared components, validates all patterns with the most complex module (CCTV Requests), then introduces a unified incident entry form as the single creation path for all 7 types, followed by module-specific index pages, analytics, reporting, and admin tools. Each phase delivers a coherent, verifiable capability.

## Phases

**Phase Numbering:**
- Integer phases (1, 2, 3): Planned milestone work
- Decimal phases (2.1, 2.2): Urgent insertions (marked with INSERTED)

Decimal phases appear between their surrounding integers in numeric order.

- [x] **Phase 1: Foundation & Data Layer** - Auth, RBAC, migrations, reference data, document numbering, audit trail
- [x] **Phase 2: App Layout & Shell** - Dark sidebar, navigation, topbar, responsive shell, flash messages (completed 2026-03-07)
- [x] **Phase 3: Shared Components** - DataTable, photo upload, filter bar, form inputs, modals, status badges (completed 2026-03-07)
- [x] **Phase 4: CCTV Footage Requests** - First module with approval workflow, validating all shared infrastructure (completed 2026-03-07)
- [x] **Phase 5: Unified Incident Entry Form** - Single 5-step form for creating all 7 incident types with role-based filtering and auto-routing (completed 2026-03-08)
- [x] **Phase 6: Traffic Violations** - Both with-OVR and without-OVR index pages, filtering, export (completed 2026-03-07)
- [x] **Phase 7: Apprehensions & Accidents** - Formal apprehensions and vehicular/emergency accidents index pages (completed 2026-03-07)
- [x] **Phase 8: Waste & Electrical Incidents** - Illegal waste disposal and electrical incidents index pages (completed 2026-03-08)
- [x] **Phase 9: Analytics Dashboard** - Summary cards, charts, barangay/operator tables, activity feed (completed 2026-03-08)
- [x] **Phase 10: Reports & Exports** - Styled Excel and PDF report generation across all modules (completed 2026-03-08)
- [x] **Phase 11: Admin & Management** - User/operator/barangay management, audit log viewer, ownership enforcement (completed 2026-03-08)
- [x] **Phase 12: Login Page Redesign & Welcome Redirect** - Branded dark login page matching prototype, welcome page conditional redirect (completed 2026-03-08)

## Phase Details

### Phase 1: Foundation & Data Layer
**Goal**: Operators and admins can authenticate with username/password, the system enforces role-based access, and all foundational data (barangays, operators, document numbering) is in place
**Depends on**: Nothing (first phase)
**Requirements**: FOUN-01, FOUN-02, FOUN-03, FOUN-04, FOUN-05, FOUN-06, FOUN-07, FOUN-08, FOUN-09, FOUN-10, FOUN-11, FOUN-12
**Success Criteria** (what must be TRUE):
  1. User can log in with username and password (not email) and session persists across browser refresh
  2. Admin can assign roles (admin, operator, enforcer) to users and role-restricted routes reject unauthorized access
  3. 18 Navotas barangays and operator records with team/badge/shift data exist as seeded reference data
  4. Document number service generates unique MMDDYY-#### numbers with correct module suffixes under concurrent requests
  5. All create/update/delete operations produce audit log entries with user, action, changed fields, IP, and timestamp
**Plans:** 4 plans

Plans:
- [x] 01-01-PLAN.md -- Install Spatie packages and create all database migrations
- [x] 01-02-PLAN.md -- Configure auth for username login, RBAC middleware, update Login.vue
- [x] 01-03-PLAN.md -- Create all Eloquent models, enums, factories, DocumentNumberService, and audit tests
- [x] 01-04-PLAN.md -- Create seeders (roles, barangays, operators, admin user) and integration tests

### Phase 2: App Layout & Shell
**Goal**: Users see a polished, prototype-matching application shell with navigation, responsive behavior, and feedback mechanisms
**Depends on**: Phase 1
**Requirements**: LAYO-01, LAYO-02, LAYO-03, LAYO-04, LAYO-05, LAYO-06
**Success Criteria** (what must be TRUE):
  1. App displays fixed dark navy sidebar (240px) with Outfit + IBM Plex Mono fonts matching the HTML prototype
  2. Sidebar shows module navigation links with active state highlighting and collapses to hamburger menu on mobile
  3. Top bar displays breadcrumb trail, current user name/role, and working logout button
  4. Flash messages (success/error/warning) appear on actions and auto-dismiss after 5 seconds
**Plans:** 2/2 plans complete

Plans:
- [x] 02-01-PLAN.md -- Theme foundation: fonts, CSS variables, sidebar width, HandleInertiaRequests flash/counts, placeholder routes, remove dark mode
- [x] 02-02-PLAN.md -- Navigation restructure: sectioned sidebar, role-based visibility, badge counts, top bar action slot, flash toasts, tests

### Phase 3: Shared Components
**Goal**: Reusable UI components exist for data tables, photo uploads, filters, and form inputs so that all 7 modules can be built without duplication
**Depends on**: Phase 2
**Requirements**: COMP-01, COMP-02, COMP-03, COMP-04, COMP-05, COMP-06, COMP-07, COMP-08
**Success Criteria** (what must be TRUE):
  1. DataTable component renders with server-side sorting, filtering, and pagination (25/50/100 rows per page) using TanStack Table
  2. Photo upload component shows immediate thumbnail preview, enforces max 10MB and JPG/PNG/WEBP, and photos become non-deletable after record submission
  3. Filter bar with date range picker and dropdown filters (barangay, type, operator, status) syncs filter state to URL parameters
  4. Form input components (text, select, date, time, textarea) show real-time validation feedback on invalid input
  5. Modal and status badge components render correctly (confirmation dialogs work, status pills show correct colors)
**Plans:** 3/3 plans complete

Plans:
- [x] 03-01-PLAN.md -- Install TanStack Table, build DataTable, FilterBar, Pagination, and useTableFilters composable
- [x] 03-02-PLAN.md -- Create form input wrappers (FormField, FormSelect, FormDateInput, FormTimeInput, FormTextarea), StatusBadge, and ConfirmDialog
- [x] 03-03-PLAN.md -- Build PhotoUpload component with drag-and-drop, validation, thumbnail previews, and backend upload tests

### Phase 4: CCTV Footage Requests
**Goal**: Operators can create, track, and manage CCTV footage requests through the full approval workflow, validating all shared components end-to-end
**Depends on**: Phase 3
**Requirements**: RQST-01, RQST-02, RQST-03, RQST-04, RQST-05, RQST-06, RQST-07, RQST-08, RQST-09, RQST-10, RQST-11
**Success Criteria** (what must be TRUE):
  1. Operator can create a footage request that auto-generates a MMDDYY-#### document number and select from 18 case types or enter free text
  2. Request follows approval workflow: open -> for_approval -> approved -> closed (NEGATIVE results skip directly to closed)
  3. Admin can approve a request and issue a CSP number
  4. User can filter requests by date range, result, case type, barangay, and operator, and sort by any column
  5. User can export filtered request results to an Excel file
**Plans:** 2/2 plans complete

Plans:
- [x] 04-01-PLAN.md -- Backend: controller, form requests, policy, export class, routes, TypeScript types, and feature tests
- [x] 04-02-PLAN.md -- Frontend: Vue Index page with data table, filter bar, create/edit/view/approve modals, export button, and human verification

### Phase 5: Unified Incident Entry Form
**Goal**: Operators can log any of the 7 incident types from a single 5-step form accessible from any page, with role-based type filtering and automatic routing to the correct module table
**Depends on**: Phase 4
**Requirements**: UNIF-01, UNIF-02, UNIF-03, UNIF-04, UNIF-05, UNIF-06, UNIF-07, UNIF-08, UNIF-09, UNIF-10, UNIF-11, UNIF-12, UNIF-13
**Spec Reference**: `docs/unified_entry_form_spec.md`
**Success Criteria** (what must be TRUE):
  1. User can open unified form via floating "+" button on any authenticated page or Ctrl/Cmd+N keyboard shortcut
  2. Form presents 7 incident type cards filtered by user role (enforcer sees only violations + apprehensions)
  3. 5-step wizard (Type -> Shared Info -> Type Details -> Photos -> Review) with back/next navigation preserving field state
  4. Submitting the form saves to the correct module table (cctv_requests, violations, accidents, apprehensions, waste_disposals, electrical_incidents) with auto-generated doc number
  5. After save, user is redirected to the module's index page with the new record highlighted via pulse animation
**Plans:** 3/3 plans complete

Plans:
- [x] 05-01-PLAN.md -- Backend: migration, model updates, IncidentController, IncidentService, StoreIncidentRequest, Gate authorization, routes, feature tests
- [x] 05-02-PLAN.md -- Frontend: Create.vue page, IncidentForm wizard, FormStepper, TypeSelector, SharedFields, 7 TypeFields components, PhotoStep, FormReview
- [x] 05-03-PLAN.md -- Integration: FAB button, Ctrl+N shortcut, sidebar nav item, highlight-pulse animation, human verification

### Phase 6: Traffic Violations
**Goal**: Operators can log and track traffic violations both with and without OVR citation numbers, including photo evidence and enforcer assignments
**Depends on**: Phase 5
**Requirements**: VOVR-01, VOVR-02, VOVR-03, VOVR-04, VOVR-05, VOVR-06, VOVR-07, VNOV-01, VNOV-02, VNOV-03, VNOV-04
**Success Criteria** (what must be TRUE):
  1. Operator can log a traffic violation with type, vehicle info, plate number, location, barangay, and assigned enforcer/operator
  2. For violations with OVR: operator can upload before/after photos and OVR photo, enter OVR/NV-series citation number, and doc number gets -A suffix
  3. For violations without OVR: operator can record action taken as free text and set outcome (Resolved/Unresolved/Pending)
  4. User can filter violations by type, date range, and barangay, and export filtered results to Excel
**Plans:** 2/2 plans complete

Plans:
- [x] 06-01-PLAN.md -- Backend: ViolationController, UpdateViolationRequest, ViolationPolicy, export classes, model enhancements (scopeFiltered, type constants), routes, badge count split, TypeScript types, feature tests
- [x] 06-02-PLAN.md -- Frontend: Install shadcn Tabs, violations Index.vue with tabbed DataTable (With OVR / Without OVR), view/edit modals with photo lightbox, filter bar, per-tab export, sidebar sub-items with badge counts, human verification

### Phase 7: Apprehensions & Accidents
**Goal**: Operators can log formal apprehensions with CTPMO integration and vehicular/emergency accidents with party type classification
**Depends on**: Phase 5
**Requirements**: APPR-01, APPR-02, APPR-03, APPR-04, APPR-05, APPR-06, APPR-07, APPR-08, ACCD-01, ACCD-02, ACCD-03, ACCD-04, ACCD-05, ACCD-06
**Success Criteria** (what must be TRUE):
  1. Operator can log apprehension with auto-generated -R suffix doc number, violation type dropdown, auto-formatted plate number, NV-series OVR number, and assigned CTPMO/operator
  2. Operator can upload apprehension and OVR photos for each apprehension record
  3. Operator can log accident with -MA suffix doc number, party type selection (Individual/Pedestrian/Passenger), vehicles involved, and photo/OVR photo uploads
  4. User can filter and export both apprehensions (by date, violation type, barangay) and accidents (by date, barangay, party type) to Excel
**Plans:** 2/2 plans complete

Plans:
- [x] 07-01-PLAN.md -- Backend: ApprehensionController, AccidentController, form requests, policies, export classes, model scopes, routes, TypeScript types, StatusBadge party type variants, feature tests
- [x] 07-02-PLAN.md -- Frontend: apprehensions/Index.vue and accidents/Index.vue with DataTable, FilterBar, view/edit modals, photo lightbox, export, human verification

### Phase 8: Waste & Electrical Incidents
**Goal**: Operators can log waste disposal incidents with before/after photo tracking and cleanup coordination, and log electrical incidents
**Depends on**: Phase 5
**Requirements**: WAST-01, WAST-02, WAST-03, WAST-04, WAST-05, WAST-06, WAST-07, ELEC-01, ELEC-02, ELEC-03, ELEC-04, ELEC-05, ELEC-06
**Success Criteria** (what must be TRUE):
  1. Operator can log waste disposal incident with ticket number, location/barangay, before/after photos, action taken, CENRO notes, and cleanup timestamp
  2. Operator can log electrical incident with doc number, location/barangay, action taken, and photo upload
  3. User can filter both modules by date range and barangay, and export filtered results to Excel
**Plans:** 2/2 plans complete

Plans:
- [x] 08-01-PLAN.md -- Backend: WasteDisposalController, ElectricalIncidentController, form requests, policies, export classes, model scopes, routes, TypeScript types, StatusBadge cleanup variant, feature tests
- [x] 08-02-PLAN.md -- Frontend: waste-disposals/Index.vue and electrical-incidents/Index.vue with DataTable, FilterBar, view/edit modals, side-by-side photo comparison (waste), photo lightbox, export, human verification

### Phase 9: Analytics Dashboard
**Goal**: Admin and operators can view aggregated analytics across all 7 modules with interactive charts, summary cards, and filterable tables
**Depends on**: Phases 5, 6, 7, 8
**Requirements**: DASH-01, DASH-02, DASH-03, DASH-04, DASH-05, DASH-06, DASH-07, DASH-08, DASH-09
**Success Criteria** (what must be TRUE):
  1. Dashboard displays summary cards showing total counts per module for current month and year
  2. Charts render: monthly requests bar chart, POSITIVE/NEGATIVE doughnut chart, top 10 case types, violations by type
  3. Sortable tables show incidents per barangay and requests handled per operator
  4. Activity feed shows last 20 records across all modules
  5. Dashboard filters by year, month, and barangay update all widgets
**Plans:** 3/3 plans complete

Plans:
- [x] 09-01-PLAN.md -- Backend: DashboardService, DashboardController, TypeScript types, route update, feature tests
- [x] 09-02-PLAN.md -- Frontend: Install chart.js + vue-chartjs, Dashboard.vue with header, filters, summary cards, 4 chart components
- [x] 09-03-PLAN.md -- Frontend: BarangayTable, OperatorTable, ActivityFeed components, wire into Dashboard, human verification

### Phase 10: Reports & Exports
**Goal**: Users can generate styled Excel and PDF reports for all 7 modules from a dedicated Reports page with per-report filter controls
**Depends on**: Phases 5, 6, 7, 8
**Requirements**: REPT-01, REPT-02, REPT-03, REPT-04, REPT-05, REPT-06, REPT-07, REPT-08
**Success Criteria** (what must be TRUE):
  1. User can generate CCTV Requests Summary, Violations, Apprehensions, Waste Disposal, and Electrical Incidents reports (Excel/PDF) for a chosen date range
  2. User can generate Monthly Accommodation Report as a formatted PDF with city logo and cross-module summary
  3. User can generate Annual Summary Report (PDF/Excel) covering the full year across all modules
  4. All exports respect the active filter set (date range, barangay, case type) and a reports page provides export controls
**Plans:** 3/3 plans complete

Plans:
- [x] 10-01-PLAN.md -- Backend infrastructure: install DomPDF, HasReportStyling trait, ReportController, routes, CCTV Requests + Violations styled exports and PDF templates, tests
- [x] 10-02-PLAN.md -- Remaining reports: Apprehensions, Waste Disposal, Electrical exports + ReportService + Monthly Accommodation + Annual Summary (cross-module), tests
- [x] 10-03-PLAN.md -- Frontend: Reports/Index.vue page with 7 report cards in responsive grid, ReportCard component with filters and generate dropdown, human verification

### Phase 11: Admin & Management
**Goal**: Admins can manage users, operators, and barangays, view audit logs, and the system enforces record ownership rules
**Depends on**: Phase 1
**Requirements**: ADMN-01, ADMN-02, ADMN-03, ADMN-04, ADMN-05, ADMN-06, ADMN-07
**Success Criteria** (what must be TRUE):
  1. Admin can create, edit, and deactivate user accounts and assign roles (admin, operator, enforcer)
  2. Admin can create, edit, and deactivate operators with name, badge number, team, and shift
  3. Admin can manage barangay records (name, captain, zone) and view a filterable audit log (by user, action, date)
  4. Operator can edit only their own records while admin can edit any record; only admin can delete (with confirmation dialog)
**Plans:** 2/2 plans complete

Plans:
- [x] 11-01-PLAN.md -- Backend: EnsureUserIsActive middleware, soft delete migration, SoftDeletes on all models, ownership enforcement in 6 policies, admin CRUD controllers, form requests, routes, TypeScript types, tests
- [x] 11-02-PLAN.md -- Frontend: Users/Operators/Barangays admin pages with modal CRUD forms, audit log page with expandable rows, ownership-based edit/delete visibility on all module pages, human verification

### Phase 12: Login Page Redesign & Welcome Redirect
**Goal**: Login page matches the HTML prototype's branded dark navy design with CCTV-MES branding, and the welcome page redirects to login (guest) or dashboard (authenticated)
**Depends on**: Phase 11
**Requirements**: LOGN-01, LOGN-02, LOGN-03, LOGN-04
**Success Criteria** (what must be TRUE):
  1. Guest visiting / is redirected to /login
  2. Authenticated user visiting / is redirected to /dashboard
  3. Login page displays dark navy background (#0a1628) with city seal, CCTV-MES title, frosted glass card, dark inputs with leading icons, gradient blue button, and footer
  4. Login form submission still authenticates correctly (existing auth tests pass)
**Plans:** 1/1 plans complete

Plans:
- [ ] 12-01-PLAN.md -- Welcome redirect route with tests, Login.vue rewrite as standalone dark branded page

## Progress

**Execution Order:**
Phases execute in numeric order: 1 -> 2 -> 3 -> 4 -> 5 -> 6/7/8 (parallel-capable) -> 9/10 (parallel-capable) -> 11 -> 12

| Phase | Plans Complete | Status | Completed |
|-------|----------------|--------|-----------|
| 1. Foundation & Data Layer | 4/4 | Complete | 2026-03-07 |
| 2. App Layout & Shell | 2/2 | Complete   | 2026-03-07 |
| 3. Shared Components | 3/3 | Complete | 2026-03-07 |
| 4. CCTV Footage Requests | 2/2 | Complete   | 2026-03-07 |
| 5. Unified Incident Entry Form | 3/3 | Complete   | 2026-03-08 |
| 6. Traffic Violations | 2/2 | Complete   | 2026-03-07 |
| 7. Apprehensions & Accidents | 2/2 | Complete   | 2026-03-07 |
| 8. Waste & Electrical Incidents | 2/2 | Complete   | 2026-03-08 |
| 9. Analytics Dashboard | 3/3 | Complete   | 2026-03-08 |
| 10. Reports & Exports | 3/3 | Complete    | 2026-03-08 |
| 11. Admin & Management | 2/2 | Complete    | 2026-03-08 |
| 12. Login Page Redesign & Welcome Redirect | 1/1 | Complete    | 2026-03-08 |
| 13. Add viewer role for LGU administrative users | 2/2 | Complete    | 2026-03-08 |
| 14. Convert table rows to mobile card view | 2/2 | Complete    | 2026-03-08 |

### Phase 13: Add viewer role for LGU administrative users

**Goal:** Add read-only "viewer" role for LGU administrative officials who need to monitor CCTV operations without creating, editing, or deleting records
**Requirements**: VIEW-01, VIEW-02, VIEW-03, VIEW-04, VIEW-05, VIEW-06, VIEW-07, VIEW-08, VIEW-09, VIEW-10, VIEW-11
**Depends on:** Phase 12
**Plans:** 2/2 plans complete

Plans:
- [x] 13-01-PLAN.md -- Backend: seed viewer role, update all 6 policies with viewer denial, gate denial, route middleware protection, admin user management updates, comprehensive tests
- [ ] 13-02-PLAN.md -- Frontend: sidebar permissions, FAB hiding, NavUser label mapping, module page isViewer checks

### Phase 14: Convert table rows to mobile card view for enforcers

**Goal:** On mobile screens (below 768px), all 6 module index pages display records as scannable card views instead of table rows, with tap-to-view details and three-dot action menus
**Requirements**: MOBILE-CARD-01, MOBILE-CARD-02
**Depends on:** Phase 13
**Plans:** 2/2 plans complete

Plans:
- [x] 14-01-PLAN.md -- Extend DataTable with responsive card slot and sort dropdown, create CardActionMenu component
- [ ] 14-02-PLAN.md -- Add card templates to all 6 module Index pages with module-specific fields, human verification
