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
- ✓ Incident ticketing system — extend incident form with reporter info, source type, and ticket creation — v2.0
- ✓ Department/responder CRUD — admin-managed list of assignable departments — v2.0
- ✓ Ticket assignment — operator manually assigns tickets to departments — v2.0
- ✓ Ticket lifecycle — Open → Assigned → In Progress → Resolved → Closed status flow — v2.0
- ✓ Responder resolution — assigned personnel update status and add resolution notes — v2.0
- ✓ SMS notifications — operator notifies reporter via SMS (Semaphore provider, queued sends) — v2.0
- ✓ Public tracking portal — unauthenticated page at /track for tracking number lookup — v2.0
- ✓ Tracking number generation — auto-generated unique NVT-XXXXXX per ticket — v2.0

### Active

#### Current Milestone: v3.0 Dynamic Incident Types & Categories

**Goal:** Replace the 7 hardcoded incident types with a dynamic, admin-configurable system — categories, custom field builder, data migration, and ticketing integration.

**Target features:**
- Admin-managed incident categories (grouping incident types)
- Dynamic incident type creation within categories
- Common shared fields (date, location, description, photos) for all types
- Custom field builder per type (text, number, dropdown, date, checkbox, file upload)
- Migration of existing 7 hardcoded types and historical data into the dynamic system
- Ticketing integration for dynamically created incident types

### Out of Scope

- Data migration from existing Excel spreadsheets — deferred to post-launch phase
- Real-time notifications / WebSocket push — polling sufficient for current scale
- External API integrations (PNP, LTO, MMDA) — no public APIs available
- Mobile native app — responsive web with card views sufficient
- Video footage storage/playback — system tracks metadata only, not video files
- Cross-module search — potential future enhancement
- PWA manifest — potential future enhancement
- Draft save/restore via localStorage — nice-to-have UX deferred
- Auto-triggered SMS on status transitions — manual send proves useful first
- Auto-assignment routing rules — manual assignment faster at 14-operator scale
- Public complaint submission form — intake stays operator-driven
- Citizen account creation — anonymous tracking via number sufficient

## Context

- **Current state:** v2.0 shipped (2026-03-17). ~48,000 LOC (25K PHP, 21K Vue, 2K TypeScript). Full CCTV-MES system with all 7 modules + incident ticketing & processing. 20 phases completed across 2 milestones.
- **Users:** CCTV Division Head (admin), 14+ CCTV Operators (primary users), CTPMO Enforcers (field users on mobile), LGU Administrative Officials (viewers), City IT Department (maintainers), Reporters (public tracking portal).
- **Tech stack:** Laravel 12, Vue 3 (Composition API), Inertia.js 2, MySQL 8, Tailwind CSS v4, TanStack Table, Chart.js, PhpSpreadsheet, DomPDF, spatie/laravel-permission, spatie/laravel-activitylog, spatie/laravel-medialibrary, Semaphore SMS API.
- **Deployment target:** Ubuntu 22.04 LTS, Nginx, PHP 8.4+, MySQL 8.0+, accessed at `cctv.navotas.gov.ph`.

## Constraints

- **Tech stack:** Laravel 12, Vue 3 (Composition API), Inertia.js 2, MySQL 8, Tailwind CSS — non-negotiable per spec
- **Auth:** Fortify with 2FA + spatie/laravel-permission for 4-role RBAC
- **Design:** Must match approved HTML prototype — colors, layout, typography, component patterns
- **Devices:** Desktop-first for control center operators, mobile card views for field enforcers
- **Data integrity:** All form inputs validated via Laravel FormRequest classes; photos non-deletable after submission; audit trail on all CRUD operations
- **Security:** Session-based auth, CSRF protection, server-side authorization via policies, no client-side role enforcement
- **SMS:** Semaphore priority messages, operator-triggered only, pluggable driver pattern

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
| Polymorphic ticket model | ticketable morph instead of nullable FKs — cleaner, extensible | ✓ Good — works for all 7 types |
| Non-sequential tracking numbers | NVT-XXXXXX random token prevents guessing; not DocumentNumberService pattern | ✓ Good — secure for public portal |
| Deactivate-only departments | No delete route — prevents orphaned FK references in tickets | ✓ Good — safe data integrity |
| Forward-only ticket lifecycle | No reopen/unassign — government accountability requires clear audit trail | ✓ Good — prevents status gaming |
| Pluggable SMS driver | SmsDriverInterface + config-driven binding — swap providers without code change | ✓ Good — LogSmsDriver for dev, Semaphore for prod |
| Semaphore priority messages | Philippine-focused, faster delivery for government notifications | ✓ Good — appropriate for context |
| Queued SMS sends | Non-blocking via Laravel jobs, 3 retries with backoff | ✓ Good — operator not blocked by API latency |
| Public portal matches login design | Dark branded aesthetic consistent across public-facing pages | ✓ Good — professional government identity |
| Rate-limited tracking lookup | 10/min per IP + generic error messages prevent enumeration | ✓ Good — defense-in-depth |

---
*Last updated: 2026-03-18 after v3.0 milestone start*
