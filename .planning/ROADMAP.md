# Roadmap: CCTV-MES

## Milestones

- v1.0 MVP - Phases 1-14 (shipped 2026-03-08)
- v2.0 Incident Ticketing & Processing - Phases 15-20 (shipped 2026-03-17)
- v3.0 Dynamic Incident Types & Categories - Phases 21-28 (in progress)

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

<details>
<summary>v2.0 Incident Ticketing & Processing (Phases 15-20) - SHIPPED 2026-03-17</summary>

- [x] Phase 15: Department Admin CRUD (2/2 plans) - completed 2026-03-15
- [x] Phase 16: Ticket Data Model & Service Layer (3/3 plans) - completed 2026-03-15
- [x] Phase 17: Incident Form Extension (2/2 plans) - completed 2026-03-16
- [x] Phase 18: Ticket Management UI (4/4 plans) - completed 2026-03-16
- [x] Phase 19: Public Tracking Portal (2/2 plans) - completed 2026-03-16
- [x] Phase 20: SMS Notifications (2/2 plans) - completed 2026-03-17

</details>

### v3.0 Dynamic Incident Types & Categories (In Progress)

**Milestone Goal:** Replace the 7 hardcoded incident types with an admin-configurable dynamic system -- categories, types, custom field builder, dynamic forms, and data migration.

- [x] **Phase 21: Schema Foundation** (2 plans) - Data models, migrations, field_schema format design, and seed existing 7 types as dynamic definitions (completed 2026-03-18)
- [x] **Phase 22: Category & Type Admin** (3 plans) - Admin CRUD pages for incident categories and incident types with role permissions and cloning (completed 2026-03-18)
- [x] **Phase 23: Custom Field Builder** (2 plans) - Visual field builder UI for admin to define, order, and configure custom fields per incident type (completed 2026-03-18)
- [x] **Phase 24: Dynamic Incident Form** (2 plans) - Replace hardcoded TypeField components with schema-driven dynamic form rendering and validation (completed 2026-03-18)
- [x] **Phase 25: Dynamic Listing & Navigation** (2 plans) - Unified incident listing with dynamic columns and database-driven sidebar navigation (completed 2026-03-18)
- [x] **Phase 26: Service Layer Adaptation** (3 plans) - Dashboard analytics, report exports, and ticketing system adapted to unified Incident model (completed 2026-03-18)
- [x] **Phase 27: Data Migration & Cleanup** (2 plans) - Migrate historical data from 7 tables, update ticket morphs and media references, decommission old code (completed 2026-03-18)
- [x] **Phase 28: v3.0 Polish & Fixes** (2 plans) - Fix Edit button 404, TypeScript type gaps, auto_fill_enforcer preservation, dead code removal, Wayfinder regeneration, pre-existing test fixes (completed 2026-03-18)

## Phase Details

### Phase 21: Schema Foundation
**Goal**: The data infrastructure exists for dynamic incident categories, types, and field schemas -- all 7 existing types are represented as dynamic type definitions
**Depends on**: Nothing (first phase of v3.0)
**Requirements**: MIG-04
**Plans:** 2/2 plans complete
Plans:
- [ ] 21-01-PLAN.md -- Data models, migrations, factories, FieldSchemaValidator, DocumentNumberService extension
- [ ] 21-02-PLAN.md -- IncidentTypeSeeder (3 categories + 7 types), comprehensive tests
**Success Criteria** (what must be TRUE):
  1. IncidentCategory, IncidentType, and Incident models exist with migrations and all relationships defined
  2. The field_schema JSON format is finalized and validated against all 7 existing incident types (each type's specific fields are expressible in the schema)
  3. Running the seeder creates all 7 existing incident types as dynamic IncidentType records with correct field schemas, categories, icons, and ordering
  4. The Incident model stores shared fields (date, time, location, barangay, operator) as columns and type-specific data in a custom_fields JSON column

### Phase 22: Category & Type Admin
**Goal**: Admin users can fully manage incident categories and types through the web interface
**Depends on**: Phase 21
**Requirements**: CAT-01, CAT-02, CAT-03, TYPE-01, TYPE-02, TYPE-03, TYPE-04, TYPE-05
**Plans:** 3/3 plans complete
Plans:
- [x] 22-01-PLAN.md -- Backend controllers, FormRequests, routes, and Pest tests for category and type CRUD
- [x] 22-02-PLAN.md -- Shared components: IconPicker, ColorPicker, DynamicIcon, dependency installation
- [x] 22-03-PLAN.md -- Frontend tree page with slide-overs, drag-and-drop, toggle, clone, sidebar link
**Success Criteria** (what must be TRUE):
  1. Admin can create a new category with name, description, icon, and color, and it appears in the category list
  2. Admin can edit any category's details and delete categories that have no types assigned
  3. Admin can drag categories to reorder them, and the new order persists in the sidebar and type selector
  4. Admin can create, edit, deactivate, and reactivate incident types within categories, and deactivated types are hidden from operators but preserve historical records
  5. Admin can configure which roles can see/create each type, and can clone an existing type's field configuration as a starting point for a new type

### Phase 23: Custom Field Builder
**Goal**: Admin users can visually define and configure the custom fields that appear on each incident type's form
**Depends on**: Phase 22
**Requirements**: FIELD-01, FIELD-02, FIELD-03, FIELD-04, FIELD-05
**Plans:** 2/2 plans complete
Plans:
- [x] 23-01-PLAN.md -- Backend: controller methods, UpdateFieldSchemaRequest, routes, Pest tests
- [x] 23-02-PLAN.md -- Frontend: Fields.vue builder page, Index.vue integration, human verification
**Success Criteria** (what must be TRUE):
  1. Admin can add custom fields of any supported type (text, number, dropdown, date, checkbox, file upload) to an incident type and see them listed in the field builder
  2. Admin can mark each field as required or optional, and the setting is stored in the field schema
  3. Admin can drag-and-drop fields to reorder them, and the display order is reflected in the incident form
  4. Admin can define dropdown options for dropdown-type fields (add, edit, remove choices)

### Phase 24: Dynamic Incident Form
**Goal**: Operators create incidents using a form that renders dynamically from the type's field schema instead of hardcoded Vue components
**Depends on**: Phase 23
**Requirements**: FORM-01, FORM-02, FORM-03, FORM-04
**Plans:** 2/2 plans complete
Plans:
- [ ] 24-01-PLAN.md -- Backend: DynamicIncidentService, StoreDynamicIncidentRequest, IncidentController update, gate, Pest tests
- [ ] 24-02-PLAN.md -- Frontend: DynamicTypeSelector, DynamicFieldRenderer, DynamicFields, DynamicFormReview, IncidentForm rewrite, human verification
**Success Criteria** (what must be TRUE):
  1. The incident form renders input fields dynamically based on the selected type's field_schema -- no hardcoded TypeField components are used for field rendering
  2. Server-side validation rules are generated from field_schema definitions (required/optional, type constraints), and invalid submissions show appropriate error messages
  3. The type selector displays categories and types from the database with their configured icons and colors, respecting the admin-set display order
  4. Photo upload slots are configurable per incident type via field schema, and photos are attached correctly to the unified Incident model

### Phase 25: Dynamic Listing & Navigation
**Goal**: Operators can browse and filter incidents through dynamic listing pages and database-driven sidebar navigation
**Depends on**: Phase 24
**Requirements**: LIST-01, LIST-02, LIST-03
**Plans:** 2/2 plans complete
Plans:
- [x] 25-01-PLAN.md -- Backend: IncidentListingController, ListIncidentsRequest, Incident::scopeFiltered, routes, HandleInertiaRequests shared props, Pest tests
- [x] 25-02-PLAN.md -- Frontend: TypeIndex.vue dynamic listing page, AppSidebar dynamic categories, FloatingActionButton context-aware, human verification
**Success Criteria** (what must be TRUE):
  1. A unified incident listing page shows columns dynamically based on the selected type's field schema, replacing the 7 separate module index pages
  2. Sidebar navigation renders categories and their types from the database, reflecting admin-configured order, icons, and colors
  3. The incident listing supports server-side filtering, sorting, and pagination on both shared columns and dynamic custom fields

### Phase 26: Service Layer Adaptation
**Goal**: Dashboard analytics, report exports, and ticketing all work correctly with the unified Incident model and dynamic types
**Depends on**: Phase 25
**Requirements**: SVC-01, SVC-02, SVC-03
**Plans:** 3/3 plans complete
Plans:
- [x] 26-01-PLAN.md -- Dashboard backend rewrite (DashboardService, DashboardController, models) + frontend (SummaryCards, charts, filters, enforcer dashboard, types)
- [x] 26-02-PLAN.md -- Reports backend (ReportService, ReportController, DynamicIncidentReportExport, Blade templates) + frontend (reports page dynamic cards)
- [x] 26-03-PLAN.md -- Ticketing adaptation (TicketService, TicketController, TicketExport) + listing enhancements (status badges, Create Ticket button)
**Success Criteria** (what must be TRUE):
  1. Dashboard summary cards, charts, and activity feed display correct data from the unified incidents table, filterable by dynamic type
  2. Report exports (Excel and PDF) generate dynamic column headers from each type's field schema and include the correct custom field values
  3. Tickets can be created, assigned, and tracked for any dynamically-created incident type, with the same lifecycle as hardcoded types

### Phase 27: Data Migration & Cleanup
**Goal**: All historical incident data is migrated to the unified system and old hardcoded code is removed
**Depends on**: Phase 26
**Requirements**: MIG-01, MIG-02, MIG-03
**Plans:** 2/2 plans complete
Plans:
- [x] 27-01-PLAN.md -- Migration Artisan command (migrate:incidents) with dry-run, per-type filter, idempotency, ticket morph updates, media transfers, activity log migration, Pest tests
- [ ] 27-02-PLAN.md -- Drop legacy tables migration, inline seeder constants, clean all PHP/Vue/route references, delete 60+ obsolete files, fix remaining tests
**Success Criteria** (what must be TRUE):
  1. All historical records from the 7 existing incident tables are present in the unified incidents table with correct shared fields and custom_fields JSON
  2. All existing ticket morph references point to the unified Incident model, and ticket detail pages display correctly for migrated incidents
  3. All Spatie media records (photos) are transferred to the unified Incident model, and photos display correctly on migrated incident detail views
  4. Old incident models, controllers, Vue TypeField components, and module index pages are removed -- the codebase uses only the dynamic system

### Phase 28: v3.0 Polish & Fixes
**Goal**: All integration gaps and tech debt identified by the v3.0 milestone audit are resolved
**Depends on**: Phase 27
**Gap Closure:** Closes gaps INT-01, INT-02, INT-03 + tech debt from audit
**Plans:** 2/2 plans complete
Plans:
- [ ] 28-01-PLAN.md -- Fix INT-01 (Edit button removal), INT-02 (ticket_info.id type), INT-03 (auto_fill_enforcer preservation), dead code + stale Wayfinder cleanup
- [ ] 28-02-PLAN.md -- Fix AuditLogTest morph alias assertions, phpunit.xml memory limit, full suite verification
**Success Criteria** (what must be TRUE):
  1. Edit Incident button either navigates to a working edit page or is removed/hidden (no 404)
  2. `ticket_info` TypeScript type includes `id` field matching backend data
  3. `auto_fill_enforcer` flag is preserved when admin saves field schema through the builder UI
  4. Stale Wayfinder action files for deleted controllers are removed
  5. Dead `enforcerNames` prop computation and `create-dynamic-incident` gate are removed
  6. AuditLogTest and ReportExportTest pre-existing failures are fixed
  7. Full test suite passes with 0 failures

## Progress

**Execution Order:**
Phases execute in numeric order: 21 -> 22 -> 23 -> 24 -> 25 -> 26 -> 27 -> 28

| Phase | Milestone | Plans Complete | Status | Completed |
|-------|-----------|----------------|--------|-----------|
| 1-14 | v1.0 | 31/31 | Complete | 2026-03-08 |
| 15-20 | v2.0 | 15/15 | Complete | 2026-03-17 |
| 21. Schema Foundation | 2/2 | Complete    | 2026-03-18 | - |
| 22. Category & Type Admin | 3/3 | Complete    | 2026-03-18 | - |
| 23. Custom Field Builder | 2/2 | Complete    | 2026-03-18 | - |
| 24. Dynamic Incident Form | 2/2 | Complete    | 2026-03-18 | - |
| 25. Dynamic Listing & Navigation | 2/2 | Complete    | 2026-03-18 | - |
| 26. Service Layer Adaptation | 3/3 | Complete    | 2026-03-18 | - |
| 27. Data Migration & Cleanup | 2/2 | Complete    | 2026-03-18 | - |
| 28. v3.0 Polish & Fixes | 2/2 | Complete    | 2026-03-18 | - |

---
*v1.0 details: `.planning/milestones/v1.0-ROADMAP.md`*
*v2.0 details: `.planning/milestones/v2.0-ROADMAP.md`*
*Last updated: 2026-03-19 after Phase 28 planning*
