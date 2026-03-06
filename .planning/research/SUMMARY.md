# Project Research Summary

**Project:** CCTV Monitoring & Enforcement System (CCTV-MES) -- Navotas City
**Domain:** Government CCTV Incident Monitoring & Enforcement (Excel-to-Web Replacement)
**Researched:** 2026-03-07
**Confidence:** HIGH

## Executive Summary

The CCTV-MES is a multi-module government CRUD system that replaces an Excel-based workflow used by 14+ operators across 4 rotating teams in the Navotas City CCTV Division. It tracks incidents across 7 categories (footage requests, traffic violations with/without OVR, vehicular accidents, apprehensions, waste disposal, electrical incidents), each with unique fields but shared patterns: document numbering, photo evidence, barangay tagging, operator assignment, and audit trails. The existing Laravel 12 + Vue 3 + Inertia.js scaffold already provides authentication (Fortify with 2FA), UI primitives (shadcn-vue), and TypeScript route generation (Wayfinder). The recommended approach is to build shared infrastructure first (document numbering, reusable DataTable/FileUpload components, RBAC), validate it through the most complex module (CCTV Requests with its approval workflow), then roll out the remaining 6 modules using proven patterns.

The stack research confirms that the existing scaffold covers 80% of the technology needs. Only 6 PHP packages (spatie/laravel-permission, spatie/laravel-activitylog, spatie/laravel-medialibrary, phpoffice/phpspreadsheet, phpoffice/phpword, intervention/image) and 4 NPM packages (@tanstack/vue-table, apexcharts, vue3-apexcharts, dayjs) need to be added. Several dev spec recommendations are outdated and should be ignored -- notably, Ziggy (replaced by Wayfinder), axios (replaced by Inertia router), Chart.js (replaced by ApexCharts), and Maatwebsite/Laravel-Excel (incompatible with Laravel 12).

The primary risks are: (1) document number race conditions causing duplicate official government documents -- solved with a dedicated counter table and DB-level locking; (2) photo evidence immutability not enforced at the storage layer -- solved with model events that prevent modification of photo fields after creation; (3) session expiry causing data loss on long forms -- solved with autosave to localStorage and session keepalive pings; and (4) N+1 query explosion on dashboard and index pages -- solved with `Model::preventLazyLoading()` and server-side pagination from day one. All four critical pitfalls have well-documented prevention strategies.

## Key Findings

### Recommended Stack

The project already has Laravel 12, Vue 3, Inertia.js 2, Tailwind CSS 4, Fortify, Wayfinder, and shadcn-vue installed. The additions are minimal and targeted. See STACK.md for full details including version compatibility matrix and installation commands.

**Core technologies to add:**
- **spatie/laravel-permission@^7.2:** RBAC for admin/operator/enforcer roles -- industry standard, confirmed compatible with PHP 8.5.2 and Laravel 12
- **spatie/laravel-activitylog@^4.12:** Audit trail for government compliance -- auto-logs model events with who/what/when/changed-fields
- **spatie/laravel-medialibrary@^11.21:** Photo evidence management with collections, thumbnails, and multi-model association
- **phpoffice/phpspreadsheet@^5.5:** Excel exports (direct, NOT via Maatwebsite wrapper due to Laravel 12 incompatibility)
- **phpoffice/phpword@^1.4:** Word document generation for formal reports (Monthly Accommodation Report)
- **@tanstack/vue-table@^8.21:** Headless DataTable with server-side pagination, sorting, filtering
- **apexcharts@^4 + vue3-apexcharts@^1.11:** Dashboard charts with built-in interactivity, dark theme, and export
- **dayjs@^1.11:** Lightweight date formatting for frontend display

**Do NOT install:** Ziggy, axios, moment.js, Pinia, Laravel Echo, Maatwebsite/Laravel-Excel. See STACK.md "What NOT to Use" section for rationale.

### Expected Features

All 7 modules are required for launch -- operators cannot partially switch from Excel. If even one category is missing, the Excel file stays open. See FEATURES.md for full feature landscape and dependency graph.

**Must have (table stakes):**
- All 7 incident CRUD modules with unique fields per module
- Auto-generated document numbers (MMDDYY-####-SUFFIX) with DB locking
- Role-based access control (admin, operator, enforcer)
- Photo upload with preview and non-deletable evidence post-submission
- DataTables with server-side sort, filter, pagination on every module
- Date range filtering on every index page
- Excel export respecting active filters for every module
- CCTV Request approval workflow (open -> for_approval -> approved -> closed)
- Audit trail on all CRUD operations
- Mobile-responsive views for field enforcers
- Username-based authentication (not email)

**Should have (differentiators over Excel -- v1.x):**
- Analytics dashboard with summary cards, trend charts, and breakdowns
- Word export for Monthly Accommodation Report
- Cross-module global search
- Operator performance metrics
- Barangay incident heatmap

**Defer (v2+):**
- Real-time notifications (use Inertia polling if needed)
- PWA manifest for mobile home screen
- Historical Excel data migration
- Bulk operations

### Architecture Approach

Standard Laravel monolith with Inertia.js SPA bridge. One resource controller per module, shared services for cross-cutting logic (DocumentNumberService, ReportExportService, DashboardStatsService), policies for authorization on every model, and Eloquent API Resources for data shaping. Frontend uses Vue 3 Composition API with reusable components (DataTable, FileUpload, form inputs) and composables (useFilters, usePermissions). See ARCHITECTURE.md for full project structure and data flow diagrams.

**Major components:**
1. **Module Controllers (7)** -- CRUD operations with server-side filtering, authorization via policies, Inertia rendering
2. **DocumentNumberService** -- Shared auto-numbering with DB-level locking for concurrency safety across all modules
3. **DataTable + FileUpload Components** -- Reusable Vue components wrapping TanStack Table and file upload with preview; all 7 modules reuse these
4. **DashboardStatsService** -- Aggregate queries across all module tables with caching, powering summary cards and charts
5. **ReportExportService** -- Excel/Word generation using PhpSpreadsheet/PhpWord with chunked queries for memory safety
6. **HandleInertiaRequests Middleware** -- Shares auth context (user, role, flash messages) with every page for frontend permission checks

### Critical Pitfalls

See PITFALLS.md for all 13 pitfalls with detailed prevention strategies.

1. **Document number race conditions** -- Use a dedicated `document_counters` table with `lockForUpdate()` in a transaction. Add unique DB constraints on `doc_number` columns. Stress-test with 20 concurrent requests. (Phase: Foundation)
2. **Photo evidence immutability** -- Prevent modification of photo fields in model `updating` events. Store SHA-256 hashes for integrity verification. Never allow `Storage::delete()` on evidence paths from application code. (Phase: First module)
3. **Session expiry data loss (419 errors)** -- Autosave form data to localStorage. Implement session keepalive via Inertia polling. Catch 419 errors in Inertia error handler and preserve form state. (Phase: First module)
4. **N+1 query explosion** -- Enable `Model::preventLazyLoading()` in development. Use eager loading in all controllers. Use raw aggregate queries (not Eloquent models) for dashboard statistics. Use Inertia deferred props for non-critical dashboard widgets. (Phase: Foundation onward)
5. **Export memory exhaustion** -- Chunk queries when writing spreadsheet rows. Queue exports exceeding 1,000 rows. Set explicit memory limits on export routes. (Phase: Reports)

## Implications for Roadmap

Based on research, 6 phases are recommended. This structure follows directly from the architecture dependency graph and groups features by shared infrastructure needs.

### Phase 1: Foundation and Infrastructure
**Rationale:** Every module depends on authentication, RBAC, reference data, and the document numbering service. Nothing else can be built or tested without these in place.
**Delivers:** Working auth flow with role checks, seeded reference data (18 barangays, operators, roles), extended User model with role/operator relationships, middleware stack (RoleMiddleware, CheckActiveUser), sidebar navigation with module links, database migrations for all tables.
**Addresses:** Auth + RBAC, Barangay reference data, Operator management, Document number service, App layout
**Avoids:** Document number race conditions (Pitfall 1), Date/time format inconsistency (Pitfall 10), Permission cache staleness (Pitfall 8), Activity log bloat defaults (Pitfall 6)
**Stack elements:** spatie/laravel-permission, spatie/laravel-activitylog (configured selectively)

### Phase 2: Shared UI Components
**Rationale:** All 7 modules reuse the same DataTable, FileUpload, form inputs, and composables. Building these before any module prevents duplication and ensures consistent UX.
**Delivers:** DataTable component (TanStack Table wrapper with server-side pagination), FileUpload component (with preview, evidence immutability), form components (TextInput, SelectInput, DateInput, etc.), useFilters composable (URL-synced filter state), usePermissions composable
**Addresses:** DataTable with sort/filter/pagination, Photo upload with preview, Non-deletable evidence rule
**Avoids:** Client-side table filtering on growing datasets (Pitfall 7), Session expiry data loss (Pitfall 3 -- build autosave composable here)
**Stack elements:** @tanstack/vue-table, dayjs

### Phase 3: First Module -- CCTV Requests (Validation Phase)
**Rationale:** CCTV Requests is the most complex module (multi-step approval workflow, CSP number issuance, result classification). Building it first validates all shared components end-to-end. If DataTable, FileUpload, or DocumentNumberService has bugs, they surface here rather than in 6 parallel modules.
**Delivers:** Full CRUD for CCTV Requests with approval workflow (open -> for_approval -> approved -> closed), status transitions, policy-based authorization, Excel export for this module
**Addresses:** CCTV Request approval workflow, Document number auto-generation, Photo evidence, Excel export
**Avoids:** Photo evidence immutability gaps (Pitfall 2), N+1 queries (Pitfall 4)
**Implements:** Module Controller pattern, FormRequest pair pattern, Policy-based authorization

### Phase 4: Remaining 6 Modules
**Rationale:** With Phase 3 validating all shared components, these 6 modules are pattern-replication work. They can be built in any order, though grouping Violations + Apprehensions together makes sense since they share CTPMO enforcer references, violation types, and plate numbers.
**Delivers:** Traffic Violations with OVR, Traffic Violations without OVR, Vehicular Accidents, Apprehensions, Waste Disposal (before/after photos), Electrical Incidents. Each with full CRUD, DataTable, photo upload, document numbering, and Excel export.
**Addresses:** All 7 incident CRUD modules, Date range filtering, Mobile-responsive views
**Avoids:** Shared Violation controller complexity (Pitfall 11 -- use separate controllers for with-OVR/without-OVR), Operator deactivation edge cases (Pitfall 13)
**Suggested build order within phase:**
1. Violations with OVR (most complex after Requests -- OVR photo, plate number, citation tracking)
2. Violations without OVR (shares model with #1, simpler form)
3. Apprehensions (shares CTPMO enforcer reference data with violations)
4. Vehicular Accidents (independent, straightforward CRUD)
5. Waste Disposal (unique before/after photo pair requirement)
6. Electrical Incidents (simplest module)

### Phase 5: Analytics Dashboard and Reports
**Rationale:** Dashboard requires data from all 7 modules to be meaningful. Report exports reference module-specific fields. Both depend on Phases 3-4 being complete and having real data to display.
**Delivers:** Dashboard with summary cards, bar chart (monthly trends), doughnut chart (result breakdown), barangay incident table, operator performance table, activity feed. Excel export for all modules (if not already built per-module in Phase 4). Word export for Monthly Accommodation Report.
**Addresses:** Analytics dashboard, Word export, Operator performance metrics, Barangay heatmap, Activity feed
**Avoids:** N+1 query explosion on dashboard (Pitfall 4 -- use DashboardStatsService with raw aggregates), Export memory exhaustion (Pitfall 5 -- chunked queries)
**Stack elements:** apexcharts, vue3-apexcharts, phpoffice/phpword

### Phase 6: Admin Tools and Hardening
**Rationale:** User/operator management CRUD and the audit log viewer are admin-only features that do not block operator workflow. Security hardening (rate limiting, CORS, policy audit) is best done when all routes and controllers exist.
**Delivers:** User management CRUD (admin only), Operator management CRUD (admin only), Barangay management CRUD (admin only), Audit log viewer (read-only, admin only), Security review (rate limiting on auth, CSRF verification, policy completeness audit)
**Addresses:** User management, Operator management, Audit trail viewing, Cross-module search (if time permits)
**Avoids:** Operator management edge cases (Pitfall 13 -- dropdown filtering for active vs inactive)

### Phase Ordering Rationale

- **Phase 1 before everything:** Auth, RBAC, and reference data are hard dependencies for all modules. No module form can render without barangay/operator dropdowns. No controller can authorize without roles.
- **Phase 2 before any module:** Building shared components (DataTable, FileUpload) once prevents 7x duplication and ensures consistency. The autosave composable and server-side pagination pattern must be established before the first form is built.
- **Phase 3 as the validation gate:** The riskiest phase. All architectural decisions are tested here. If something is wrong with the server-side pagination approach, the document numbering service, or the photo upload flow, it is caught and fixed before 6 more modules are built on the same foundation.
- **Phase 4 as the throughput phase:** With patterns proven in Phase 3, each module is a templated build. Estimated 2-3 days per module vs 5-7 days for Phase 3. Violations and Apprehensions should be built together to share reference data components.
- **Phase 5 after data exists:** Dashboard charts are meaningless without data. Building the dashboard last ensures operators have 2+ weeks of real data for the analytics to provide value.
- **Phase 6 as polish:** Admin tools and security hardening are important but do not block the core operator workflow. The system is usable (by operators) without a user management UI -- admin can seed users via artisan commands initially.

### Research Flags

Phases likely needing deeper research during planning:
- **Phase 3 (CCTV Requests):** The approval workflow state machine (open -> for_approval -> approved -> closed) and CSP number issuance need careful design. Research the dev spec's workflow rules in detail during phase planning.
- **Phase 5 (Dashboard + Reports):** The Monthly Accommodation Report Word template format must be obtained from the CCTV Division Head. Cannot build pixel-perfect exports without the actual template. ApexCharts configuration for the specific chart types also warrants phase-level research.

Phases with standard patterns (skip research-phase):
- **Phase 1 (Foundation):** Spatie permission setup, migrations, seeders, and middleware are all well-documented Laravel patterns.
- **Phase 2 (Shared Components):** TanStack Table server-side pagination and file upload components have established patterns.
- **Phase 4 (Remaining Modules):** Pattern replication from Phase 3. No new architectural decisions.
- **Phase 6 (Admin + Hardening):** Standard CRUD and security checklist.

## Confidence Assessment

| Area | Confidence | Notes |
|------|------------|-------|
| Stack | HIGH | All packages verified on Packagist/npm with exact version compatibility against PHP 8.5.2 and Laravel 12. Dev spec corrections identified and documented. |
| Features | HIGH | Features derived from the authoritative dev spec and PROJECT.md. Feature dependencies mapped. MVP clearly defined -- all 7 modules required for launch. |
| Architecture | HIGH | Standard Laravel + Inertia patterns. Project structure extends existing scaffold conventions. Build order derived from dependency analysis. |
| Pitfalls | HIGH | 13 pitfalls identified across 3 severity levels. All critical pitfalls have code-level prevention strategies. Phase warnings mapped. Sources include official package documentation and real-world issue trackers. |

**Overall confidence:** HIGH

### Gaps to Address

- **Monthly Accommodation Report template:** The exact Word document format must be obtained from the CCTV Division Head before Phase 5 report export work begins. Without it, exports will not match expectations and risk rejection (Pitfall 12).
- **Existing Excel report formats:** Collect current Excel templates for side-by-side validation of export output. Critical for user acceptance.
- **Production deployment specifics:** The dev spec references Ubuntu server with Nginx. Storage symlink, file permissions, and Nginx `client_max_body_size` need verification against the actual server environment (Pitfall 9).
- **Historical data volume:** The dev spec does not specify how many historical records exist in Excel. This affects whether data migration (deferred to v1.x) is a 100-row or 10,000-row problem, which impacts the migration approach.
- **Intervention Image vs Spatie Image:** The STACK.md lists intervention/image-laravel as MEDIUM confidence. If using spatie/laravel-medialibrary, its built-in spatie/image package may handle thumbnail generation without needing Intervention separately. Validate during Phase 2 implementation.

## Sources

### Primary (HIGH confidence)
- Navotas CCTV-MES Dev Spec (`docs/CCTV_MES_Dev_Spec.md`) -- authoritative project specification
- Project definition (`.planning/PROJECT.md`) -- project context and requirements
- Existing codebase analysis -- Laravel 12 + Breeze + Fortify + Inertia + Vue 3 scaffold
- HTML prototype (`docs/cctv_prototype_4.html`) -- approved UI reference
- Packagist version data for all PHP packages (compatibility verified)
- npm registry data for all JS packages

### Secondary (MEDIUM confidence)
- CivicPlus, GovPilot, Axon -- government enforcement system feature patterns
- Philippine eGovPH traffic violation system -- local government context
- Spatie package documentation and GitHub issues -- pitfall patterns and prevention
- PhpSpreadsheet/PhpWord documentation -- memory management and template processing
- Brookings Institution / Third Stage Consulting -- government IT project failure patterns
- Laravel community resources -- 419 errors, storage symlinks, N+1 prevention

### Tertiary (LOW confidence)
- Maatwebsite/Laravel-Excel Laravel 12 incompatibility -- based on GitHub issue reports, not independently verified
- Intervention Image v3 vs v4 -- v4 is beta, recommendation to use v3 engine needs validation at install time

---
*Research completed: 2026-03-07*
*Ready for roadmap: yes*
