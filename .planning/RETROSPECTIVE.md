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

## Cross-Milestone Trends

### Process Evolution

| Milestone | Commits | Phases | Key Change |
|-----------|---------|--------|------------|
| v1.0 | 200 | 14 | Initial build — established all patterns |

### Cumulative Quality

| Milestone | LOC | Files | Zero-Dep Additions |
|-----------|-----|-------|-------------------|
| v1.0 | 54,895 | 663 | Full system from scratch |

### Top Lessons (Verified Across Milestones)

1. Shared components before module work eliminates duplication
2. Human verification checkpoints are worth the pause — they catch real issues
