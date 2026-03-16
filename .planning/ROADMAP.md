# Roadmap: CCTV-MES

## Milestones

- v1.0 MVP - Phases 1-14 (shipped 2026-03-08)
- v2.0 Incident Ticketing & Processing - Phases 15-20 (in progress)

## Phases

<details>
<summary>v1.0 MVP (Phases 1-14) - SHIPPED 2026-03-08</summary>

- [x] Phase 1: Foundation & Data Layer (4/4 plans) - completed 2026-03-07
- [x] Phase 2: App Layout & Shell (2/2 plans) - completed 2026-03-07
- [x] Phase 3: Shared Components (3/3 plans) - completed 2026-03-07
- [x] Phase 4: CCTV Footage Requests (2/2 plans) - completed 2026-03-07
- [x] Phase 5: Unified Incident Entry Form (3/3 plans) - completed 2026-03-08
- [x] Phase 6: Traffic Violations (2/2 plans) - completed 2026-03-07
- [x] Phase 7: Apprehensions & Accidents (2/2 plans) - completed 2026-03-07
- [x] Phase 8: Waste & Electrical Incidents (2/2 plans) - completed 2026-03-08
- [x] Phase 9: Analytics Dashboard (3/3 plans) - completed 2026-03-08
- [x] Phase 10: Reports & Exports (3/3 plans) - completed 2026-03-08
- [x] Phase 11: Admin & Management (2/2 plans) - completed 2026-03-08
- [x] Phase 12: Login Page Redesign (1/1 plan) - completed 2026-03-08
- [x] Phase 13: Viewer Role (2/2 plans) - completed 2026-03-08
- [x] Phase 14: Mobile Card View (2/2 plans) - completed 2026-03-08

</details>

### v2.0 Incident Ticketing & Processing

**Milestone Goal:** Incident reports become actionable tickets tracked from report to resolution, with department assignment, lifecycle management, SMS notifications, and a public tracking portal.

- [x] **Phase 15: Department Admin CRUD** - Admin manages assignable departments before tickets can reference them (completed 2026-03-15)
- [x] **Phase 16: Ticket Data Model & Service Layer** - Schema, models, services, and SMS driver abstraction for the entire ticketing backend (completed 2026-03-15)
- [x] **Phase 17: Incident Form Extension** - Reporter info capture and ticket creation integrated into the unified incident form (completed 2026-03-16)
- [x] **Phase 18: Ticket Management UI** - Operator ticket queue, assignment workflow, responder resolution, exports, and dashboard widget (completed 2026-03-16)
- [x] **Phase 19: Public Tracking Portal** - Unauthenticated tracking number lookup with curated safe fields (completed 2026-03-16)
- [x] **Phase 20: SMS Notifications** - Operator-triggered SMS to reporters with real provider driver (completed 2026-03-17)

## Phase Details

### Phase 15: Department Admin CRUD
**Goal**: Admin can manage the list of departments that tickets are assigned to
**Depends on**: Nothing (first phase of v2.0)
**Requirements**: ASGN-01
**Success Criteria** (what must be TRUE):
  1. Admin can create a new department with name and contact info
  2. Admin can edit an existing department's details
  3. Admin can activate or deactivate a department (deactivated departments do not appear in assignment dropdowns)
  4. Department list page shows all departments with status, sortable and filterable via DataTable
**Plans**: 2 plans

Plans:
- [x] 15-01-PLAN.md — Backend: Department model, migration, factory, controller, form requests, routes, and feature tests
- [ ] 15-02-PLAN.md — Frontend: TypeScript type, Vue page with DataTable/Dialog modals, and sidebar navigation entry

### Phase 16: Ticket Data Model & Service Layer
**Goal**: Complete backend data layer for ticketing -- schema, models, services, and pluggable SMS abstraction -- verified by tests before any UI work
**Depends on**: Phase 15 (departments table must exist for tickets.department_id FK)
**Requirements**: TKTC-02, TKTC-03, TKTC-04, NOTF-02
**Success Criteria** (what must be TRUE):
  1. Ticket can be created programmatically with a polymorphic link to any of the 7 incident types and receives a unique non-sequential tracking number
  2. Ticket status transitions follow the enforced lifecycle (Open -> Assigned -> In Progress -> Resolved -> Closed) and return 422 for invalid transitions
  3. Every status change is recorded in ticket_status_history with actor, timestamp, and optional note, and logged in the audit trail
  4. SMS sends go through a pluggable driver interface; LogSmsDriver logs messages in development without external dependencies
  5. All behaviors verified by feature tests exercising TicketService directly
**Plans**: 3 plans

Plans:
- [ ] 16-01-PLAN.md — Schema, enums, models, factories, and morph map registration (Wave 1)
- [ ] 16-02-PLAN.md — TrackingNumberService, TicketService, and feature tests (Wave 2)
- [ ] 16-03-PLAN.md — SmsDriverInterface, LogSmsDriver, SmsService, config, and feature tests (Wave 2)

### Phase 17: Incident Form Extension
**Goal**: Operators can capture reporter information and create a ticket when logging an incident through the unified form
**Depends on**: Phase 16 (Ticket model and TicketService must exist)
**Requirements**: TKTC-01
**Success Criteria** (what must be TRUE):
  1. Operator sees optional reporter fields (name, phone, source type) in the incident form
  2. When reporter info is provided, submitting the form creates a ticket linked to the incident with status Open
  3. Tracking number is displayed in the success flash message after submission
  4. Incident creation still works without reporter info (ticket is not created when reporter fields are empty)
**Plans**: 2 plans

Plans:
- [ ] 17-01-PLAN.md — Backend: TicketSourceType label, validation rules, IncidentService ticket integration, controller update, and feature tests
- [ ] 17-02-PLAN.md — Frontend: IncidentFormData type extension, SharedFields reporter section, FormReview reporter card, prop wiring

### Phase 18: Ticket Management UI
**Goal**: Operators can manage the full ticket lifecycle -- view queue, assign to departments, track status, resolve with notes, export, and see ticket metrics on the dashboard
**Depends on**: Phase 17 (tickets must be creatable from the incident form)
**Requirements**: ASGN-02, ASGN-03, ASGN-04, ASGN-05, TKUI-01, TKUI-02, TKUI-03, TKUI-04
**Success Criteria** (what must be TRUE):
  1. Operator can view a ticket list page with server-side filtering by status, department, date range, and incident type
  2. Operator can assign a ticket to an active department from the ticket detail page
  3. Assigned responder can update ticket status to In Progress and later resolve with required resolution notes
  4. Ticket detail page shows full information including a chronological status change timeline
  5. Operator can export a filtered ticket list to Excel
  6. Dashboard shows a ticket summary widget with open/assigned/in-progress counts and average resolution time
  7. Admin can view department performance metrics (tickets assigned, resolved, average resolution time)
  8. Reporter phone number is hidden from Enforcer and Viewer roles in all ticket views
**Plans**: 4 plans

Plans:
- [ ] 18-01-PLAN.md — Backend: TicketController (index/show/assign/transition/export), FormRequests, TicketExport, routes, User department_id migration, TypeScript types, StatusBadge variants, and feature tests (Wave 1)
- [ ] 18-02-PLAN.md — Frontend: Ticket list page (Index.vue) with DataTable, FilterBar, export, mobile cards, sidebar nav (Wave 2)
- [ ] 18-03-PLAN.md — Frontend: Ticket detail page (Show.vue) with TicketTimeline, assignment, lifecycle controls, resolution modal (Wave 2)
- [ ] 18-04-PLAN.md — Dashboard: TicketSummaryCards, DepartmentPerformance, DashboardService methods, user management department field (Wave 2)

### Phase 19: Public Tracking Portal
**Goal**: Reporters can check their ticket status on a public page without logging in
**Depends on**: Phase 18 (authenticated ticket flow must be proven before exposing public read-only access)
**Requirements**: PRTL-01, PRTL-02
**Success Criteria** (what must be TRUE):
  1. Reporter can visit /track, enter a tracking number, and see their ticket's current status
  2. Public portal displays only safe fields: incident type, date reported, current status, and last updated timestamp
  3. No PII (reporter name, phone), internal data (assigned department, resolution notes), or operational details are exposed
  4. Page works in an incognito browser with no active session
**Plans**: 2 plans

Plans:
- [x] 19-01-PLAN.md — Backend: TrackController, TrackTicketRequest, rate limiter, routes, and feature tests (Wave 1)
- [x] 19-02-PLAN.md — Frontend: GuestLayout, Track.vue page with form/result states, Login.vue tracking link (Wave 2)

### Phase 20: SMS Notifications
**Goal**: Operators can send SMS notifications to reporters from the ticket detail page using a real provider
**Depends on**: Phase 18 (ticket detail page and SMS driver interface must exist)
**Requirements**: NOTF-01
**Success Criteria** (what must be TRUE):
  1. Operator can trigger an SMS to the reporter from the ticket detail page with a manual send button
  2. SMS is queued and sent via the configured provider driver (not blocking the HTTP request)
  3. SMS send history is visible in the ticket detail page and logged in sms_logs
  4. Failed SMS sends are caught and logged without affecting ticket operations
**Plans**: 2 plans

Plans:
- [ ] 20-01-PLAN.md — Backend: SemaphoreSmsDriver, SendSmsJob, SmsService async refactor, sendSms controller endpoint, route, Form Request, and tests (Wave 1)
- [ ] 20-02-PLAN.md — Frontend: SmsHistoryCard component, StatusBadge SMS variants, Show.vue Send SMS button + confirmation dialog + history card (Wave 2)

## Progress

**Execution Order:**
Phases execute in numeric order: 15 -> 15.x -> 16 -> 16.x -> ... -> 20

| Phase | Milestone | Plans Complete | Status | Completed |
|-------|-----------|----------------|--------|-----------|
| 1. Foundation & Data Layer | v1.0 | 4/4 | Complete | 2026-03-07 |
| 2. App Layout & Shell | v1.0 | 2/2 | Complete | 2026-03-07 |
| 3. Shared Components | v1.0 | 3/3 | Complete | 2026-03-07 |
| 4. CCTV Footage Requests | v1.0 | 2/2 | Complete | 2026-03-07 |
| 5. Unified Incident Entry Form | v1.0 | 3/3 | Complete | 2026-03-08 |
| 6. Traffic Violations | v1.0 | 2/2 | Complete | 2026-03-07 |
| 7. Apprehensions & Accidents | v1.0 | 2/2 | Complete | 2026-03-07 |
| 8. Waste & Electrical Incidents | v1.0 | 2/2 | Complete | 2026-03-08 |
| 9. Analytics Dashboard | v1.0 | 3/3 | Complete | 2026-03-08 |
| 10. Reports & Exports | v1.0 | 3/3 | Complete | 2026-03-08 |
| 11. Admin & Management | v1.0 | 2/2 | Complete | 2026-03-08 |
| 12. Login Page Redesign | v1.0 | 1/1 | Complete | 2026-03-08 |
| 13. Viewer Role | v1.0 | 2/2 | Complete | 2026-03-08 |
| 14. Mobile Card View | v1.0 | 2/2 | Complete | 2026-03-08 |
| 15. Department Admin CRUD | 2/2 | Complete    | 2026-03-15 | - |
| 16. Ticket Data Model & Service Layer | 3/3 | Complete    | 2026-03-15 | - |
| 17. Incident Form Extension | 2/2 | Complete    | 2026-03-16 | - |
| 18. Ticket Management UI | 4/4 | Complete    | 2026-03-16 | - |
| 19. Public Tracking Portal | 2/2 | Complete    | 2026-03-16 | - |
| 20. SMS Notifications | 2/2 | Complete    | 2026-03-16 | - |

---
*v1.0 details: `.planning/milestones/v1.0-ROADMAP.md`*
*Last updated: 2026-03-17 -- v2.0 milestone complete (all 6 phases, 15 plans delivered)*
