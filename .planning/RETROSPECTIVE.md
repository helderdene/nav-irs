# Project Retrospective

*A living document updated after each milestone. Lessons feed forward into future planning.*

## Milestone: v1.0 — MVP

**Shipped:** 2026-03-08
**Phases:** 14 | **Plans:** 33 | **Commits:** 200

### What Was Built
- Complete CCTV-MES replacing Excel-based tracking for Navotas City CCTV Division
- 7 module index pages with data tables, filtering, photo evidence, and exports
- Unified 5-step incident entry form with role-based type filtering
- Analytics dashboard with charts, summary cards, and activity feed
- 8 styled report types (Excel + PDF) with cross-module summaries
- 4-role RBAC (admin, operator, enforcer, viewer) with audit trail
- Mobile card views for field enforcers
- Branded dark login page matching HTML prototype

### What Worked
- Wave-based parallel execution kept phases moving fast (2 days for 14 phases)
- Shared component phase (Phase 3) paid off — DataTable, FilterBar, StatusBadge reused across all modules
- Unified Incident Entry Form as single creation path eliminated per-module create flows
- DashboardService/ReportService patterns kept controllers thin and consistent
- Human verification checkpoints caught layout issues before they accumulated

### What Was Inefficient
- Some SUMMARY.md frontmatter inconsistencies (not all plans used same format)
- Phase 12 LOGN-* requirements referenced in ROADMAP but missing from REQUIREMENTS traceability table (documentation gap only)
- Performance metrics tracking in STATE.md was partially maintained

### Patterns Established
- Gate::authorize() instead of $this->authorize() for Laravel 12 (no AuthorizesRequests trait)
- Deny-first pattern for viewer role in policies (viewer check as first guard)
- DataTable #card scoped slot for mobile responsive views
- CardActionMenu with default slot for per-module custom actions
- Flat photo keys on useForm for reliable Inertia FormData detection
- HasReportStyling trait for consistent Excel report formatting
- DashboardService/ReportService for cross-module aggregation queries

### Key Lessons
1. Building shared components early (Phase 3) before any module work eliminates per-module duplication
2. A unified entry form as single creation path is better UX than per-module create pages
3. Server-side sorting/filtering via TanStack Table + Inertia router works well for data-heavy apps
4. Mobile card views via scoped slots keep the responsive logic in the DataTable while modules control layout

### Cost Observations
- Model mix: primarily opus for execution, sonnet for verification
- Total execution time: ~2.3 hours for 33 plans
- Average plan duration: ~7 minutes
- Notable: parallel wave execution saved significant time on independent module phases

---

## Milestone: v2.0 — Incident Ticketing & Processing

**Shipped:** 2026-03-17
**Phases:** 6 | **Plans:** 15 | **Commits:** 47

### What Was Built
- Department admin CRUD with activate/deactivate pattern (no delete)
- Ticket data model with polymorphic morph, forward-only lifecycle state machine, NVT-XXXXXX tracking numbers
- Pluggable SMS abstraction (SmsDriverInterface + LogSmsDriver + SemaphoreSmsDriver)
- Incident form extended with reporter info capture and conditional ticket creation
- Full ticket management UI — queue with 6 filters, detail page with timeline, assignment workflow, responder resolution, Excel export
- Dashboard ticket metrics (summary cards + department performance table)
- Public tracking portal at /track — unauthenticated, rate-limited, dark branded design, safe-fields-only
- SMS notifications — Semaphore priority messages, queued sends with 3x retry, send history on ticket detail

### What Worked
- Phase 16 backend-first approach (models, services, drivers, tests) gave all subsequent phases a solid foundation
- Pluggable SMS driver pattern from Phase 16 made Phase 20 straightforward — just add SemaphoreSmsDriver
- Reusing existing components (DataTable, FilterBar, StatusBadge, ConfirmDialog) kept frontend phases lean
- TicketTimeline designed for reuse in Phase 18 — considered for Phase 19 (decided against for PII safety)
- TDD approach caught wiring issues early (e.g., StatusBadge import convention)
- Public tracking portal reused Login.vue design pattern — consistent branded public pages

### What Was Inefficient
- Phase 18 VERIFICATION.md recorded a timeline prop wiring gap that was actually fixed during Phase 20 execution — stale verification artifact
- INCIDENT_TYPE_LABELS constant duplicated in TicketController and TrackController — should be a shared constant or method
- Nyquist VALIDATION.md files drafted for all 6 phases but none formally finalized
- one_liner field in SUMMARY.md frontmatter not populated (extraction returned N/A for all summaries)

### Patterns Established
- Polymorphic ticketable morph for linking tickets to any of 7 incident types
- Forward-only state machine enum (TicketStatus with transitionsTo() method)
- Pluggable driver pattern: Interface → config-driven match → AppServiceProvider binding
- GuestLayout for public pages (no sidebar/auth) alongside AppLayout for authenticated pages
- Static prefix + input pattern for formatted code entry (NVT- + 6 chars)
- Rate limiting with generic error messages for defense-in-depth on public endpoints
- Queued job with ShouldQueue + tries/backoff for external API calls
- Enforcer department scoping: query-level filtering (whereRaw('1=0') guard for null department_id)

### Key Lessons
1. Backend-first phases (data model → services → tests) before any UI work creates a rock-solid foundation
2. Pluggable driver patterns pay off quickly — Phase 20 was trivial because Phase 16 abstracted the SMS interface
3. Public-facing pages need defense-in-depth: rate limiting + generic errors + safe-field-only responses
4. Reusing component design patterns (Login.vue → Track.vue dark branded aesthetic) is faster than designing from scratch
5. Forward-only state machines are simpler to reason about and audit for government accountability

### Cost Observations
- Model mix: opus for execution, sonnet for verification/checking
- Total execution time: ~55 minutes for 15 plans
- Average plan duration: ~4 minutes (faster than v1.0's ~7 minutes)
- Notable: v2.0 was 2x faster per plan than v1.0 — established patterns and reusable components accelerated execution

---

## Milestone: v3.0 — Dynamic Incident Types & Categories

**Shipped:** 2026-03-19
**Phases:** 8 | **Plans:** 18 | **Commits:** ~107

### What Was Built
- Dynamic incident type system replacing 7 hardcoded types with admin-configurable categories and types
- Visual field builder with drag-and-drop ordering, 8 field types, dropdown options editor
- Schema-driven dynamic incident form rendering from database instead of hardcoded Vue components
- Unified `incidents` table with JSON `custom_fields` replacing 7 separate incident tables
- Dashboard analytics, report exports (Excel/PDF), and ticketing adapted to unified Incident model
- Legacy code removal: 60+ files deleted (6 models, 6 controllers, 6 policies, 12 exports, 7 Vue components)
- Gap-closure phase (28) resolving integration issues found by milestone audit

### What Worked
- Schema-first approach (Phase 21) established the data foundation that all subsequent phases built on
- field_schema JSON design expressible enough to capture all 7 existing types' fields without compromise
- Milestone audit workflow caught 3 real integration gaps (edit 404, TS type gap, field stripping) before ship
- Phase 28 gap-closure pattern: audit → plan gaps → execute fixes is an effective quality gate
- Reusing Phase 22 components (DynamicIcon, ColorPicker, IconPicker) across the entire milestone
- Parallel verification: all 8 phases verified independently, then integration checker caught cross-phase wiring issues

### What Was Inefficient
- Migration command built with TDD (17 tests, 94 assertions) then deleted because it imported old models also deleted — wasted effort, could have kept command as standalone script
- one_liner field in SUMMARY.md frontmatter still not populated (3rd milestone in a row)
- Nyquist VALIDATION.md files drafted for all 8 phases but none formally finalized (same as v2.0)
- Phase 27 verifier flagged MIG-01/02/03 as blocked even though this is a pre-launch system with no production data — verification was technically correct but practically unnecessary
- Some FormCombobox UX gap (allow_custom not enforced in frontend) shipped as tech debt

### Patterns Established
- field_schema JSON column for extensible per-type field definitions
- DynamicFieldRenderer v-if chain mapping schema types to form components
- HandleInertiaRequests shared props for sidebar categories with role filtering
- sidebarIconColorClasses / sidebarTextColorClasses static Tailwind color class maps (JIT workaround)
- auto_fill_enforcer per-field flag for role-based auto-population
- scopeFiltered() with JSON CAST for searching custom_fields
- DynamicIncidentReportExport with field_schema-driven column headers
- formatFieldValue() centralized formatter for checkbox→Yes/No, date→m/d/Y, textarea→truncated

### Key Lessons
1. Schema-first design works: invest in the data model and all layers above it become straightforward
2. Milestone audits with integration checkers catch real issues that phase-level verification misses
3. Gap-closure phases (Phase 28 pattern) are an effective post-audit quality gate
4. Deleting tested code because its dependencies were also deleted is a code management smell — consider standalone scripts or data-only migrations
5. Static Tailwind color class maps are necessary for dynamic colors from database (JIT can't compile runtime strings)
6. A unified model + JSON custom_fields scales better than N separate tables for N incident types

### Cost Observations
- Model mix: opus for execution/orchestration, sonnet for verification/integration checking
- Total execution time: ~2 hours for 18 plans across 8 phases
- Average plan duration: ~7 minutes (back to v1.0 pace — phases were more complex than v2.0)
- Notable: entire v3.0 milestone completed in 2 calendar days (2026-03-18 to 2026-03-19)

---

## Cross-Milestone Trends

### Process Evolution

| Milestone | Commits | Phases | Plans | Avg Plan Duration | Key Change |
|-----------|---------|--------|-------|-------------------|------------|
| v1.0 | 200 | 14 | 33 | ~7 min | Initial build — established all patterns |
| v2.0 | 47 | 6 | 15 | ~4 min | Extension — reused patterns, 2x faster per plan |
| v3.0 | ~107 | 8 | 18 | ~7 min | Major refactor — schema-driven architecture, audit-driven gap closure |

### Cumulative Quality

| Milestone | LOC | PHP | Vue | TypeScript | Tests |
|-----------|-----|-----|-----|------------|-------|
| v1.0 | 54,895 | — | — | — | — |
| v2.0 | ~48,064 | 25,314 | 20,931 | 1,819 | — |
| v3.0 | ~49,296 | 22,874 | 18,207 | 8,215 | 376 (1,833 assertions) |

### Top Lessons (Verified Across Milestones)

1. Shared components before module work eliminates duplication (v1.0 Phase 3 → v2.0 reuse → v3.0 DynamicIcon reuse)
2. Human verification checkpoints are worth the pause — they catch real issues (v1.0, v2.0, v3.0)
3. Backend-first / schema-first phases create solid foundations that accelerate all subsequent work (v2.0 Phase 16, v3.0 Phase 21)
4. Pluggable abstractions and extensible patterns make future extensions trivial (v2.0 SMS drivers, v3.0 dynamic types)
5. Milestone audits with integration checking catch cross-phase issues that individual phase verification misses (v3.0)
6. Gap-closure phases are an effective post-audit quality gate (v3.0 Phase 28)
