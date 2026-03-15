# CCTV Monitoring & Enforcement System (CCTV-MES)

## What This Is

A unified web application for the Navotas City CCTV Division that replaces manual Excel-based tracking of CCTV operations. It covers 7 monitoring categories — footage requests, traffic violations (with/without OVR), vehicular accidents, formal apprehensions, illegal waste disposal, and electrical incidents — with 4-role access control, automated document numbering, photo evidence management, analytics dashboards, styled report exports, and mobile card views for field enforcers. v2.0 adds incident ticketing and processing: reports from CCTV, public, responders, and barangay personnel become trackable tickets assigned to departments, with status lifecycle, SMS notifications, and a public tracking portal. Built on Laravel 12 + Vue 3 + Inertia.js with a dark sidebar / light content UI matching the approved HTML prototype.

## Core Value

CCTV operators can accurately log, track, and retrieve incident records across all 7 monitoring categories faster than the current Excel workflow, with enforced data consistency and automated document numbering. Incident reports become actionable tickets that are tracked from report to resolution.

## Requirements

### Validated

- ✓ Role-based access control (admin, operator, enforcer, viewer) via spatie/laravel-permission — v1.0
- ✓ CCTV Footage Requests module with approval workflow and document numbering — v1.0
- ✓ Traffic Violations with OVR module (photo upload, OVR/citation tracking) — v1.0
- ✓ Traffic Violations without OVR module (action tracking, outcome status) — v1.0
- ✓ Vehicular/Emergency Accidents module — v1.0
- ✓ Formal Apprehensions module (CTPMO integration) — v1.0
- ✓ Illegal Waste Disposal module (before/after photos, cleanup tracking) — v1.0
- ✓ Electrical Incidents module — v1.0
- ✓ Analytics Dashboard with charts, summary cards, and filters — v1.0
- ✓ Reports & Exports (Excel via PhpSpreadsheet, PDF via DomPDF) — v1.0
- ✓ Operator management (teams, shifts, badge numbers) — v1.0
- ✓ Barangay reference data (18 barangays seeded) — v1.0
- ✓ User management (admin only) — v1.0
- ✓ Audit trail via spatie/laravel-activitylog — v1.0
- ✓ App layout matching prototype (dark sidebar, light content, responsive) — v1.0
- ✓ DataTable component with sorting, filtering, pagination (TanStack Table) — v1.0
- ✓ Photo upload with preview and evidence rules (non-deletable after submission) — v1.0
- ✓ Document number auto-generation service (MMDDYY-#### with module suffixes) — v1.0
- ✓ Unified Incident Entry Form (single 5-step form for all 7 types, role-filtered) — v1.0
- ✓ Mobile-responsive card views for field enforcers — v1.0
- ✓ Read-only viewer role for LGU administrative officials — v1.0
- ✓ Branded dark login page matching HTML prototype — v1.0
- ✓ Fortify authentication with 2FA, email verification, password confirmation — v1.0
- ✓ Tailwind CSS + shadcn-vue component library — v1.0
- ✓ Wayfinder for TypeScript route generation — v1.0

### Active

- [ ] Incident ticketing system — extend incident form with reporter info, source type, and ticket creation
- [ ] Department/responder CRUD — admin-managed list of assignable departments
- [ ] Ticket assignment — operator manually assigns tickets to departments/responders
- [ ] Ticket lifecycle — Open → Assigned → In Progress → Resolved → Closed status flow
- [ ] Responder resolution — assigned personnel update status and add resolution notes
- [ ] SMS notifications — operator notifies reporter via SMS (pluggable driver, provider TBD)
- [ ] Public tracking portal — unauthenticated page where reporter enters tracking number to check status
- [ ] Tracking number generation — auto-generated unique tracking number per ticket

### Out of Scope

- Data migration from existing Excel spreadsheets — deferred to post-launch phase
- Real-time notifications / WebSocket push — polling sufficient for v1
- External API integrations (PNP, LTO, MMDA) — no public APIs available
- Mobile native app — responsive web with card views sufficient
- Video footage storage/playback — system tracks metadata only, not video files
- Cross-module search — deferred to v2
- PWA manifest — deferred to v2
- Draft save/restore via localStorage — nice-to-have UX deferred

## Context

- **Current state:** v1.0 shipped (2026-03-08). 54,895 LOC. Full CCTV-MES system operational with all 7 modules, dashboard, reports, admin tools, and mobile card views. v2.0 focus: incident ticketing & processing module.
- **Users:** CCTV Division Head (admin), 14+ CCTV Operators (primary users), CTPMO Enforcers (field users on mobile), LGU Administrative Officials (viewers), City IT Department (maintainers).
- **Tech stack:** Laravel 12, Vue 3 (Composition API), Inertia.js 2, MySQL 8, Tailwind CSS v4, TanStack Table, Chart.js, PhpSpreadsheet, DomPDF, spatie/laravel-permission, spatie/laravel-activitylog, spatie/laravel-medialibrary.
- **Deployment target:** Ubuntu 22.04 LTS, Nginx, PHP 8.4+, MySQL 8.0+, accessed at `cctv.navotas.gov.ph`.

## Constraints

- **Tech stack:** Laravel 12, Vue 3 (Composition API), Inertia.js 2, MySQL 8, Tailwind CSS — non-negotiable per spec
- **Auth:** Fortify with 2FA + spatie/laravel-permission for 4-role RBAC
- **Design:** Must match approved HTML prototype — colors, layout, typography, component patterns
- **Devices:** Desktop-first for control center operators, mobile card views for field enforcers
- **Data integrity:** All form inputs validated via Laravel FormRequest classes; photos non-deletable after submission; audit trail on all CRUD operations
- **Security:** Session-based auth, CSRF protection, server-side authorization via policies, no client-side role enforcement

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| Keep Fortify auth features | Already scaffolded, adds 2FA and email verification beyond spec minimum | ✓ Good — 2FA works, no extra effort |
| Use spatie/laravel-permission | Spec requires it; provides flexible role/permission management | ✓ Good — clean 4-role system |
| Match prototype UI exactly | Approved design reference with polished look; consistency matters for government app | ✓ Good — professional appearance |
| Desktop + mobile responsive | Operators at control center (desktop), enforcers in field (mobile) | ✓ Good — card views solve mobile UX |
| Data migration deferred | Get app working first, migrate historical Excel data in a later phase | — Pending |
| All 7 modules in v1 | Full system needed for CCTV team to switch from Excel completely | ✓ Good — complete replacement |
| Unified Incident Entry Form | Single creation path reduces cognitive load vs navigating to each module page | ✓ Good — clean 5-step wizard |
| TanStack Table for DataTable | Server-side sorting/filtering/pagination with Vue 3 integration | ✓ Good — consistent across all modules |
| DomPDF for PDF reports | Free, Laravel-native, sufficient for styled government reports | ✓ Good — 8 report types working |
| Viewer role added post-planning | LGU officials need monitoring access without write permissions | ✓ Good — deny-first policy pattern |
| Mobile card views for enforcers | Table rows unusable on 375px screens; cards show key fields | ✓ Good — DataTable #card slot reusable |

## Current Milestone: v2.0 Incident Ticketing & Processing

**Goal:** Add incident ticketing and processing so reports from any source (CCTV, public, responders, barangay) become trackable tickets assigned to departments, with lifecycle management, SMS notifications, and a public tracking portal.

**Target features:**
- Extend unified incident form with reporter info and ticket creation
- Department/responder CRUD for assignment targets
- Operator-driven ticket assignment
- Ticket status lifecycle (Open → Assigned → In Progress → Resolved → Closed)
- Responder resolution with notes
- SMS notifications to reporters (pluggable driver)
- Public tracking portal (tracking number lookup, no auth required)

---
*Last updated: 2026-03-16 after v2.0 milestone initialization*
