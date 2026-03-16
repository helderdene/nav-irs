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

## Cross-Milestone Trends

### Process Evolution

| Milestone | Commits | Phases | Plans | Avg Plan Duration | Key Change |
|-----------|---------|--------|-------|-------------------|------------|
| v1.0 | 200 | 14 | 33 | ~7 min | Initial build — established all patterns |
| v2.0 | 47 | 6 | 15 | ~4 min | Extension — reused patterns, 2x faster per plan |

### Cumulative Quality

| Milestone | LOC | PHP | Vue | TypeScript |
|-----------|-----|-----|-----|------------|
| v1.0 | 54,895 | — | — | — |
| v2.0 | ~48,064 | 25,314 | 20,931 | 1,819 |

### Top Lessons (Verified Across Milestones)

1. Shared components before module work eliminates duplication (v1.0 Phase 3 → v2.0 reuse)
2. Human verification checkpoints are worth the pause — they catch real issues (v1.0, v2.0)
3. Backend-first phases create solid foundations that accelerate all subsequent UI work (v2.0 Phase 16)
4. Pluggable abstractions (driver patterns) make future extensions trivial (v2.0 SMS)
5. Reusing established design patterns is faster than designing from scratch (v2.0 Track.vue from Login.vue)
